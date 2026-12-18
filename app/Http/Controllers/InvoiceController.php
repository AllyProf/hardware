<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Services\SaleStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function index()
    {
        $this->authorizeAny(['view_invoices', 'view_sales_history', 'process_sales']);

        $businessId = Auth::user()->business_id;
        $salesQuery = Sale::where('business_id', $businessId)
            ->where('payment_status', '!=', 'cancelled')
            ->where('sale_source', 'invoice');

        // Invoices are business documents — staff see their own; owners see all.
        if (! $this->actsAsBusinessWideViewer()) {
            $salesQuery->where('user_id', Auth::id());
        }

        $stats = [
            'total' => (clone $salesQuery)->count(),
            'unpaid' => (clone $salesQuery)->whereIn('payment_status', ['pending', 'partial', 'debt'])->count(),
            'total_amount' => (float) (clone $salesQuery)->sum('total_amount'),
        ];

        $sales = (clone $salesQuery)
            ->with(['user', 'customer', 'items.item'])
            ->latest()
            ->paginate(20);

        $scopedToSelf = ! $this->actsAsBusinessWideViewer();

        $customers = Customer::where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email']);

        $paymentMethods = Auth::user()->business->enabledPaymentMethods();

        return view('invoices.index', compact(
            'sales',
            'stats',
            'scopedToSelf',
            'customers',
            'paymentMethods',
        ));
    }

    public function create()
    {
        $this->authorizeAny(['create_invoices', 'process_sales']);

        $openShift = Shift::openForUser(Auth::id(), Auth::user()->business_id);
        if (Auth::user()->requiresOpenShift() && ! $openShift) {
            return redirect()->route('shifts.create')
                ->with('warning', 'Complete a physical stock check and open your shift before creating invoices.');
        }

        if ($redirect = $this->redirectIfShiftOverdue($openShift)) {
            return $redirect;
        }

        $stockService = app(SaleStockService::class);
        $stockContext = $stockService->shiftStockContext($openShift);
        $business = Auth::user()->business;

        $branchFilterId = null;
        if (! $this->actsAsBusinessWideViewer() && Auth::user()->branch_id) {
            $branchFilterId = (int) Auth::user()->branch_id;
        } elseif ($branchId = active_branch_id()) {
            $branchFilterId = $branchId;
        }

        $templates = config('category_templates', []);

        if ($branchFilterId) {
            $businessTypes = collect($business->importedTypesForBranch($branchFilterId))
                ->map(function ($type) use ($templates) {
                    $key = (string) ($type['key'] ?? '');

                    return [
                        'key' => $key,
                        'label' => (string) ($type['label'] ?? $key),
                        'icon' => $templates[$key]['icon'] ?? (str_starts_with($key, 'custom:') ? 'fa-pencil' : 'fa-store'),
                    ];
                })
                ->values()
                ->all();
        } else {
            $businessTypes = $business->posBusinessTypesMeta();
        }

        $multiBusiness = count($businessTypes) > 1;
        $activeBranchName = $branchFilterId
            ? (active_branch()?->name ?? Branch::find($branchFilterId)?->name ?? Auth::user()->branch?->name ?? 'Branch')
            : null;
        $viewingAllBranches = $this->actsAsBusinessWideViewer() && ! $branchFilterId;

        $catalogItems = Item::where('business_id', $business->id)
            ->when($branchFilterId, fn ($query) => $query->whereHas('category', fn ($cat) => $cat->where('branch_id', $branchFilterId)))
            ->with(['packagings', 'category'])
            ->orderBy('name')
            ->get()
            ->map(function ($item) use ($openShift, $stockContext, $business, $stockService) {
                $available = $stockService->availableStockForShift($item, $openShift, $stockContext);
                $price = (float) (optional($item->packagings->first())->selling_price ?? 0);
                $typeKey = $item->category?->source_business_type_key ?: 'other';

                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku ?? '',
                    'stock' => $available,
                    'price' => $price,
                    'business_type_key' => $typeKey,
                    'business_type_label' => $business->businessTypeLabel($typeKey),
                ];
            })
            ->filter(fn ($item) => $item['stock'] > 0 && $item['price'] > 0)
            ->values();

        $catalogGroups = $catalogItems
            ->groupBy('business_type_key')
            ->map(function ($items, $key) use ($business) {
                return [
                    'key' => $key,
                    'label' => $business->businessTypeLabel((string) $key),
                    'items' => $items->values()->all(),
                ];
            })
            ->values()
            ->all();

        $customers = Customer::where('business_id', Auth::user()->business_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email']);

        return view('invoices.create', compact(
            'catalogItems',
            'catalogGroups',
            'businessTypes',
            'multiBusiness',
            'customers',
            'openShift',
            'activeBranchName',
            'branchFilterId',
            'viewingAllBranches',
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeAny(['create_invoices', 'process_sales']);

        $openShift = Shift::openForUser(Auth::id(), Auth::user()->business_id);
        if (Auth::user()->requiresOpenShift() && ! $openShift) {
            return redirect()->route('shifts.create')
                ->with('error', 'Your shift is not open. Complete stock check first.');
        }

        if ($redirect = $this->redirectIfShiftOverdue($openShift)) {
            return $redirect;
        }

        $request->validate([
            'sale_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:items,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('business_id', Auth::user()->business_id)],
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:50',
            'customer_email' => 'nullable|email|max:255',
            'send_via' => 'required|in:none,whatsapp,email,both',
            'notes' => 'nullable|string|max:1000',
        ]);

        $sendVia = (string) $request->input('send_via', 'email');
        $sendWhatsapp = in_array($sendVia, ['whatsapp', 'both'], true);
        $sendEmail = in_array($sendVia, ['email', 'both'], true);
        $customerEmail = trim((string) $request->input('customer_email', ''));
        $customerPhone = trim((string) ($request->input('customer_phone') ?: ''));
        if ($request->filled('customer_id')) {
            $selectedCustomer = Customer::where('business_id', Auth::user()->business_id)
                ->where('id', $request->input('customer_id'))
                ->first();
            if ($selectedCustomer) {
                if ($customerEmail === '') {
                    $customerEmail = trim((string) ($selectedCustomer->email ?? ''));
                }
                if ($customerPhone === '') {
                    $customerPhone = trim((string) ($selectedCustomer->phone ?? ''));
                }
            }
        }

        if ($sendVia === 'none') {
            if ($customerEmail !== '') {
                $sendEmail = true;
            }
            if ($customerPhone !== '') {
                $sendWhatsapp = true;
            }
        }

        if ($sendWhatsapp && $customerPhone === '') {
            return redirect()->back()->with('error', 'Enter a customer phone number to send this invoice on WhatsApp.')->withInput();
        }
        if ($sendEmail && $customerEmail === '') {
            return redirect()->back()->with('error', 'Enter a customer email address to send this invoice by email.')->withInput();
        }

        DB::beginTransaction();

        try {
            $activeItems = array_values(array_filter($request->items, fn ($i) => ($i['qty'] ?? 0) > 0));

            if (empty($activeItems)) {
                return redirect()->back()->with('error', 'Please add at least one item with quantity.')->withInput();
            }

            $stockContext = app(SaleStockService::class)->shiftStockContext($openShift);
            $stockService = app(SaleStockService::class);

            $branchFilterId = null;
            if (! $this->actsAsBusinessWideViewer() && Auth::user()->branch_id) {
                $branchFilterId = (int) Auth::user()->branch_id;
            } elseif ($branchId = active_branch_id()) {
                $branchFilterId = $branchId;
            }

            foreach ($activeItems as $i) {
                $item = Item::with('category')->find($i['id']);

                if ($branchFilterId && (int) ($item->category?->branch_id ?? 0) !== (int) $branchFilterId) {
                    DB::rollBack();

                    return redirect()->back()
                        ->with('error', "Item {$item->name} is not available for the selected branch.")
                        ->withInput();
                }

                $available = $stockService->availableStockForShift($item, $openShift, $stockContext);

                if ((float) $i['qty'] > $available) {
                    DB::rollBack();

                    return redirect()->back()
                        ->with('error', "Not enough stock for {$item->name}. Available: {$available}.")
                        ->withInput();
                }
            }

            $totalAmount = 0;
            foreach ($activeItems as $i) {
                $totalAmount += ($i['qty'] * $i['price']);
            }

            $ref = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
            $customerFields = $this->resolveCustomerFields($request);

            $sale = Sale::create([
                'business_id' => Auth::user()->business_id,
                'user_id' => Auth::id(),
                'shift_id' => $openShift?->id,
                'reference_no' => $ref,
                'sale_source' => 'invoice',
                'stock_deducted' => false,
                'sale_date' => $request->sale_date,
                'total_amount' => $totalAmount,
                'amount_paid' => 0,
                'payment_status' => 'pending',
                'customer_id' => $customerFields['customer_id'],
                'customer_name' => $customerFields['customer_name'],
                'customer_phone' => $customerFields['customer_phone'],
                'notes' => $request->notes,
            ]);

            foreach ($activeItems as $i) {
                $subtotal = $i['qty'] * $i['price'];
                $item = Item::with('packagings')->find($i['id']);
                $packaging = $item?->packagings->sortBy('quantity_per_unit')->first();
                $unitCost = $item
                    ? app(\App\Services\SaleItemCostService::class)->resolvePackagingUnitCost($item, $packaging)
                    : 0.0;

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'item_id' => $i['id'],
                    'item_packaging_id' => $packaging?->id,
                    'quantity' => $i['qty'],
                    'unit_price' => $i['price'],
                    'list_unit_price' => $i['price'],
                    'cost_price' => $unitCost,
                    'subtotal' => $subtotal,
                ]);
            }

            DB::commit();
            $openShift?->refreshTotals();

            $sale->load(['items.item', 'user', 'customer', 'business']);
            if ($customerEmail !== '' && $sale->customer && ! filled($sale->customer->email)) {
                $sale->customer->update(['email' => $customerEmail]);
                $sale->unsetRelation('customer');
                $sale->load('customer');
            }

            $notification = app(\App\Services\BusinessInvoiceNotificationService::class)
                ->notifyCreated($sale, Auth::user(), $customerEmail !== '' ? $customerEmail : null, [
                    'email' => $sendEmail,
                    'whatsapp' => $sendWhatsapp,
                    'sms' => false,
                ]);

            $redirect = redirect()
                ->route('invoices.show', $sale)
                ->with('success', 'Invoice created.')
                ->with('open_whatsapp_url', $sendWhatsapp ? ($notification['whatsapp_url'] ?? null) : null);

            if ($sendEmail && empty($notification['email_sent'])) {
                $redirect->with('error', 'Email could not be sent.');
            }

            return $redirect;
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'Something went wrong: ' . $e->getMessage())->withInput();
        }
    }

    public function show(Sale $invoice)
    {
        $this->authorizeAny(['view_invoices', 'view_sales_history', 'process_sales']);

        if ($invoice->business_id != Auth::user()->business_id) {
            abort(403);
        }

        $this->ensureCanAccessStaffRecord((int) $invoice->user_id);

        if ($invoice->payment_status === 'cancelled') {
            return redirect()->route('invoices.index')->with('error', 'This invoice was cancelled.');
        }

        $invoice->load(['items.item', 'items.itemPackaging.packagingType', 'items.service', 'user', 'customer', 'payments.user', 'business']);

        $whatsappShare = app(\App\Services\BusinessInvoiceNotificationService::class)->whatsappShare($invoice);

        $branch = active_branch_service()->activeBranch();

        $customers = Customer::where('business_id', Auth::user()->business_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email']);

        $paymentMethods = Auth::user()->business->enabledPaymentMethods();

        return view('invoices.show', [
            'sale' => $invoice,
            'business' => Auth::user()->business,
            'whatsappShare' => $whatsappShare,
            'branch' => $branch,
            'customers' => $customers,
            'paymentMethods' => $paymentMethods,
            'paymentReceiveDetails' => collect(Auth::user()->business->paymentMethodsConfig())
                ->filter(fn ($m) => ! empty($m['enabled']))
                ->flatMap(function ($method) {
                    return collect($method['provider_accounts'] ?? [])
                        ->filter(fn ($account) => ! empty($account['pay_number']) || ! empty($account['account_name']))
                        ->map(fn ($account) => [
                            'method_key' => $method['key'],
                            'method_label' => $method['label'],
                            'platform' => $account['name'],
                            'pay_number' => $account['pay_number'] ?? '',
                            'account_name' => $account['account_name'] ?? '',
                        ]);
                })
                ->values(),
        ]);
    }

    public function send(Request $request, Sale $invoice)
    {
        $this->authorizeAny(['create_invoices', 'view_invoices', 'process_sales']);

        if ($invoice->business_id != Auth::user()->business_id) {
            abort(403);
        }

        $this->ensureCanAccessStaffRecord((int) $invoice->user_id);

        $request->validate([
            'customer_email' => 'required|email|max:255',
        ]);

        $result = app(\App\Services\BusinessInvoiceNotificationService::class)
            ->sendCreatedEmail($invoice, Auth::user(), $request->input('customer_email'));

        if ($result['success'] ?? false) {
            return redirect()->route('invoices.show', $invoice)
                ->with('success', 'Email sent.');
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('error', 'Email could not be sent.');
    }

    public function pdf(Sale $invoice)
    {
        $this->authorizeAny(['view_invoices', 'view_sales_history', 'process_sales']);

        if ($invoice->business_id != Auth::user()->business_id) {
            abort(403);
        }

        $this->ensureCanAccessStaffRecord((int) $invoice->user_id);

        return $this->pdfDownload($invoice);
    }

    public function sharedPdf(string $token)
    {
        $invoice = Sale::where('invoice_share_token', $token)
            ->where('sale_source', 'invoice')
            ->firstOrFail();

        return $this->pdfDownload($invoice);
    }

    private function pdfDownload(Sale $invoice)
    {
        $invoice->loadMissing(['business']);
        $pdf = app(\App\Services\InvoiceDocumentService::class)->renderPdf($invoice, $invoice->business);
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $invoice->reference_no).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
