<?php

namespace App\Services;

use App\Mail\CustomerInvoiceMail;
use App\Models\Business;
use App\Models\Customer;
use App\Models\CustomerSmsLog;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BusinessInvoiceNotificationService
{
    public function __construct(
        private BusinessSmsService $businessSms,
        private InvoiceDocumentService $invoiceDocuments,
        private PlatformSettingsService $platformSettings,
    ) {}

    /**
     * @param  array{email?: bool, whatsapp?: bool, sms?: bool}  $channels
     * @return array{sms_sent: bool, email_sent: bool, sms_error: ?string, email_error: ?string, whatsapp_url: ?string, whatsapp_text: string}
     */
    public function notifyCreated(Sale $sale, User $sender, ?string $overrideEmail = null, array $channels = []): array
    {
        $sale->loadMissing(['items.item', 'customer', 'business']);
        $business = $sale->business ?? Business::find($sale->business_id);

        $sendEmail = array_key_exists('email', $channels) ? (bool) $channels['email'] : true;
        $sendWhatsapp = array_key_exists('whatsapp', $channels) ? (bool) $channels['whatsapp'] : true;
        $sendSms = array_key_exists('sms', $channels) ? (bool) $channels['sms'] : false;

        if (! $business) {
            return [
                'sms_sent' => false,
                'email_sent' => false,
                'sms_error' => 'Business not found.',
                'email_error' => 'Business not found.',
                'whatsapp_url' => null,
                'whatsapp_text' => '',
            ];
        }

        $settings = $business->automationSettings();
        $vars = $this->templateVars($sale, $business);

        $smsSent = false;
        $emailSent = false;
        $smsError = null;
        $emailError = null;

        if ($sendSms && ($settings['sms_invoice_created_enabled'] ?? true)) {
            $smsResult = $this->sendSms($business, $sender, $sale, $vars);
            $smsSent = $smsResult['success'] ?? false;
            $smsError = $smsResult['error'] ?? null;
        }

        if ($sendEmail && ($settings['email_invoice_created_enabled'] ?? true)) {
            $emailResult = $this->sendEmail($business, $sender, $sale, $vars, $overrideEmail);
            $emailSent = $emailResult['success'] ?? false;
            $emailError = $emailResult['error'] ?? null;
        }

        return [
            'sms_sent' => $smsSent,
            'email_sent' => $emailSent,
            'sms_error' => $smsError,
            'email_error' => $emailError,
            'whatsapp_url' => $sendWhatsapp ? $this->whatsappUrl($sale, $business, $vars) : null,
            'whatsapp_text' => $sendWhatsapp ? $this->whatsappMessage($business, $vars) : '',
        ];
    }

    public function sendCreatedEmail(Sale $sale, User $sender, ?string $overrideEmail = null): array
    {
        $sale->loadMissing(['items.item', 'items.service', 'customer', 'business']);
        $business = $sale->business ?? Business::find($sale->business_id);
        if (! $business) {
            return ['success' => false, 'error' => 'Business not found.'];
        }

        return $this->sendEmail($business, $sender, $sale, $this->templateVars($sale, $business), $overrideEmail);
    }

    public function whatsappShare(Sale $sale): array
    {
        $sale->loadMissing(['items.item', 'items.service', 'customer', 'business']);
        $business = $sale->business ?? Business::find($sale->business_id);
        if (! $business) {
            return ['url' => 'https://wa.me/', 'text' => '', 'pdf_url' => '', 'pdf_filename' => 'invoice.pdf'];
        }

        $vars = $this->templateVars($sale, $business);

        return [
            'url' => $this->whatsappUrl($sale, $business, $vars),
            'text' => $this->whatsappMessage($business, $vars),
            'pdf_url' => $sale->invoiceShareUrl(),
            'pdf_filename' => preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $sale->reference_no).'.pdf',
        ];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    private function sendSms(Business $business, User $sender, Sale $sale, array $vars): array
    {
        $phone = trim((string) ($sale->customer_phone ?: $sale->customer?->phone));

        if ($phone === '') {
            return ['success' => false, 'error' => 'Customer has no phone number.'];
        }

        if (! $this->businessSms->allowsChannel($business, 'sms')) {
            return ['success' => false, 'error' => 'SMS is not enabled on your plan.'];
        }

        $message = $this->renderTemplate(
            $business,
            'sms_invoice_created_template',
            '{business}: Dear {customer}, invoice {reference} dated {date} for TZS {amount}. Items:{item_list} Total TZS {amount}. Balance TZS {balance}.',
            $vars,
        );

        return $this->businessSms->sendDebtorReminderSms(
            $business,
            $sender,
            $sale,
            $message,
            'invoice_created',
        );
    }

    /**
     * @return array{success: bool, error?: string}
     */
    private function sendEmail(Business $business, User $sender, Sale $sale, array $vars, ?string $overrideEmail = null): array
    {
        $email = $this->resolveCustomerEmail($sale, $overrideEmail);

        if (! filled($email)) {
            return ['success' => false, 'error' => 'Customer has no email address.'];
        }

        if (! $this->platformSettings->isMailConfigured()) {
            return ['success' => false, 'error' => 'Email is not configured on the server.'];
        }

        $customer = $this->customerModel($sale, $business, $email);
        $subject = $this->renderTemplate(
            $business,
            'email_invoice_created_subject',
            '{business} — Invoice {reference}',
            $vars,
        );
        $body = $this->renderTemplate(
            $business,
            'email_invoice_created_body',
            "Dear {customer},\n\nPlease find invoice {reference} dated {date}.\n\nItems:\n{item_list}\n\nTotal: TZS {amount}\nBalance due: TZS {balance}\n\nThe PDF invoice is attached.",
            $vars,
        );
        $attachmentPdf = $this->invoiceDocuments->renderPdf($sale, $business);

        $log = CustomerSmsLog::create([
            'business_id' => $business->id,
            'user_id' => $sender->id,
            'customer_id' => $sale->customer_id,
            'phone' => $customer->phone,
            'recipient_email' => $email,
            'recipient_name' => $customer->name,
            'message' => $body,
            'channel' => 'email',
            'purpose' => 'invoice_created',
            'status' => 'pending',
        ]);

        try {
            Mail::to($email)->send(new CustomerInvoiceMail(
                $business,
                $customer,
                $sale,
                $subject,
                $body,
                $attachmentPdf,
            ));

            $log->update(['status' => 'sent']);

            return ['success' => true];
        } catch (\Throwable $exception) {
            Log::warning('Invoice customer email failed', [
                'sale_id' => $sale->id,
                'error' => $exception->getMessage(),
            ]);

            $log->update([
                'status' => 'failed',
                'provider_response' => $exception->getMessage(),
            ]);

            return ['success' => false, 'error' => 'Email could not be sent.'];
        }
    }

    private function resolveCustomerEmail(Sale $sale, ?string $overrideEmail = null): ?string
    {
        if (filled($overrideEmail) && filter_var($overrideEmail, FILTER_VALIDATE_EMAIL)) {
            return $overrideEmail;
        }

        $sale->loadMissing('customer');
        $email = $sale->customer?->email;

        if (filled($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        return null;
    }

    private function customerModel(Sale $sale, Business $business, string $email): Customer
    {
        if ($sale->customer) {
            return $sale->customer;
        }

        return new Customer([
            'business_id' => $business->id,
            'name' => $sale->customer_name ?: 'Customer',
            'email' => $email,
            'phone' => $sale->customer_phone,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function templateVars(Sale $sale, Business $business): array
    {
        $balance = max(0, (float) $sale->total_amount - (float) $sale->amount_paid);

        return [
            'business' => $business->name,
            'customer' => $sale->customer_name ?: $sale->customer?->name ?: 'Customer',
            'reference' => (string) $sale->reference_no,
            'amount' => number_format((float) $sale->total_amount, 0),
            'balance' => number_format($balance, 0),
            'date' => \Carbon\Carbon::parse($sale->sale_date)->format('d M Y'),
            'item_list' => $this->itemListText($sale),
            'pdf_url' => $this->publicInvoiceFileUrl($sale),
        ];
    }

    public function itemListText(Sale $sale): string
    {
        $sale->loadMissing(['items.item', 'items.service']);
        $lines = [];

        foreach ($sale->items as $index => $item) {
            $name = $item->service_id
                ? ($item->line_description ?: $item->service?->name ?? 'Service')
                : ($item->item->name ?? 'Item');
            $qty = rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.') ?: '0';
            $unit = number_format((float) $item->unit_price, 0);
            $sub = number_format((float) $item->subtotal, 0);
            $lines[] = ($index + 1).') '.$name."\n   ".$qty.' x '.$unit.' = '.$sub;
        }

        return $lines !== [] ? implode("\n", $lines) : '- No items';
    }

    private function publicInvoiceFileUrl(Sale $sale): string
    {
        $url = $sale->invoiceShareUrl();
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
            return '';
        }

        return $url;
    }

    private function whatsappMessage(Business $business, array $vars): string
    {
        $customer = trim((string) ($vars['customer'] ?? ''));
        if ($customer === '' || strcasecmp($customer, 'Customer') === 0 || strcasecmp($customer, 'Walk-in') === 0) {
            $customer = 'Walk-in';
        }

        $text =
            '*'.($vars['business'] ?? $business->name)."*\n".
            'Invoice: *'.($vars['reference'] ?? '')."*\n".
            'Date: '.($vars['date'] ?? '')."\n".
            'Customer: '.$customer."\n\n".
            "*Items*\n".($vars['item_list'] ?? '')."\n\n".
            '*Total:* TZS '.($vars['amount'] ?? '0')."\n".
            '*Balance:* TZS '.($vars['balance'] ?? '0');

        $pdfUrl = trim((string) ($vars['pdf_url'] ?? ''));
        if ($pdfUrl !== '') {
            $text .= "\n\nInvoice PDF:\n".$pdfUrl;
        }

        return trim($text);
    }

    private function whatsappUrl(Sale $sale, Business $business, array $vars): string
    {
        $phone = Customer::normalizePhone($sale->customer_phone ?: $sale->customer?->phone);
        $digits = $phone ? ltrim($phone, '+') : '';

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($this->whatsappMessage($business, $vars));
    }

    private function renderTemplate(Business $business, string $key, string $default, array $vars): string
    {
        $template = (string) ($business->automationSettings()[$key] ?? $default);

        foreach ($vars as $placeholder => $value) {
            $template = str_replace('{'.$placeholder.'}', $value, $template);
        }

        return trim($template);
    }
}
