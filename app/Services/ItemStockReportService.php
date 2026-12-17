<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Item;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ItemStockReportService
{
    private const ACCENT = '940000';

    private const CATEGORY_BG = 'FDECEA';

    private const LOW_STOCK_BG = 'FFF3CD';

    private const ALT_ROW = 'F9F9F9';

    public function build(
        User $user,
        ?int $branchFilterIdOverride = null,
        ?Business $businessOverride = null,
        bool $paginate = true
    ): array {
        $business = $businessOverride ?? $user->business;
        $businessId = $business->id;
        $automation = $business->automationSettings();
        $lowStockThreshold = (int) ($automation['low_stock_threshold'] ?? 5);
        $canViewValue = (bool) $user->seesBusinessWideData();
        $search = trim((string) request('q', ''));
        $categoryFilter = trim((string) request('category', 'all'));

        $branchFilterId = $branchFilterIdOverride;
        if ($branchFilterId === null) {
            if (! $canViewValue && $user->branch_id) {
                $branchFilterId = (int) $user->branch_id;
            } elseif ($branchId = active_branch_id()) {
                $branchFilterId = $branchId;
            }
        }

        $viewingAllBranches = $canViewValue && ! $branchFilterId;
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

        $itemsQuery = Item::where('business_id', $businessId)
            ->where('current_stock', '>', 0)
            ->whereNotNull('category_id')
            ->with(['category', 'packagings.packagingType', 'receivingPackaging'])
            ->orderBy('name');

        if ($branchFilterId) {
            $itemsQuery->where(function ($query) use ($branchFilterId) {
                $query->whereHas('category', function ($categoryQuery) use ($branchFilterId) {
                    $categoryQuery->where('branch_id', $branchFilterId)
                        ->orWhereNull('branch_id');
                });
            });
        }

        if ($search !== '') {
            $itemsQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%')
                    ->orWhere('brand', 'like', '%'.$search.'%');
            });
        }

        $items = $itemsQuery->get();

        $activeBranchName = $branchFilterId
            ? (active_branch()?->name ?? Branch::find($branchFilterId)?->name ?? $user->branch?->name ?? 'Branch')
            : null;

        $normalizer = app(ItemPackagingNormalizer::class);
        $stockDisplay = app(ItemStockDisplayService::class);

        $stockItems = $items->map(function ($item) use ($lowStockThreshold, $business, $normalizer, $stockDisplay) {
            $packagingModels = $item->packagings->sortBy('quantity_per_unit')->values();
            $normalized = $normalizer->normalizeItemPackagings($item, $packagingModels);

            $packagingPrices = $normalized->map(function ($row) {
                $pkg = $row['packaging'];

                return [
                    'name' => $pkg->packagingType->name ?? 'Unit',
                    'quantity_per_unit' => (int) $row['quantity_per_unit'],
                    'cost_price' => (float) $pkg->cost_price,
                    'selling_price' => (float) $pkg->selling_price,
                ];
            })->values()->all();

            if ($packagingPrices === []) {
                $packagingPrices = [[
                    'name' => 'Unit',
                    'quantity_per_unit' => 1,
                    'cost_price' => 0.0,
                    'selling_price' => 0.0,
                ]];
            }

            $cartonSize = max(1, (int) ($item->units_per_receiving_pack ?? 1));
            if ($cartonSize > 1) {
                $hasCartonRow = collect($packagingPrices)->contains(
                    fn ($p) => (int) ($p['quantity_per_unit'] ?? 1) === $cartonSize
                );
                if (! $hasCartonRow) {
                    $pieceRow = collect($packagingPrices)->firstWhere('quantity_per_unit', 1) ?? $packagingPrices[0];
                    $pieceSell = (float) ($pieceRow['selling_price'] ?? 0);
                    $pieceCost = (float) ($pieceRow['cost_price'] ?? 0);
                    $recvName = trim((string) (optional($item->receivingPackaging)->name ?: 'Carton'));
                    if (preg_match('/^(piece|pieces|pc|pcs)(\s|$|\()/i', $recvName)) {
                        $recvName = 'Carton';
                    }
                    $packagingPrices[] = [
                        'name' => $recvName,
                        'quantity_per_unit' => $cartonSize,
                        'cost_price' => round($pieceCost * $cartonSize, 2),
                        'selling_price' => round($pieceSell * $cartonSize, 2),
                    ];
                }
            }

            $defaultRow = collect($packagingPrices)->firstWhere('quantity_per_unit', 1)
                ?? $packagingPrices[0];
            $sellingPrice = (float) ($defaultRow['selling_price'] ?? 0);
            $costPrice = (float) ($defaultRow['cost_price'] ?? 0);

            $pkg = $item->packagings->first();
            $unitName = optional($item->receivingPackaging)->name
                ?? $pkg->packagingType->name
                ?? 'Unit';
            $pieces = (float) $item->current_stock;
            $stockInfo = $stockDisplay->format($item, $pieces);

            [$holdingValue, $costHoldingValue] = $this->expectedValueFromStock(
                $item,
                $pieces,
                $packagingPrices,
                $item->packagings
            );
            $sellPerPiece = $pieces > 0 ? $holdingValue / $pieces : 0;
            $marginValue = $holdingValue - $costHoldingValue;
            $marginPercent = $holdingValue > 0 ? ($marginValue / $holdingValue) * 100 : 0;
            $categoryName = $item->category->name;
            $businessTypeKey = $item->category->source_business_type_key ?: 'other';
            $isLow = $pieces <= $lowStockThreshold;

            return [
                'id' => $item->id,
                'name' => $item->name,
                'sku' => $item->sku ?? '',
                'brand' => trim((string) ($item->brand ?? '')),
                'category' => $categoryName,
                'category_slug' => Str::slug($categoryName),
                'business_type_key' => $businessTypeKey,
                'business_type_label' => $business->businessTypeLabel($businessTypeKey),
                'unit' => $unitName,
                'quantity' => $pieces,
                'stock_pieces' => $pieces,
                'stock_bulk_count' => $stockInfo['bulk_count'],
                'stock_bulk_name' => $stockInfo['bulk_name'],
                'formatted_quantity' => $stockInfo['formatted_pieces'],
                'stock_display' => $stockInfo['stock_display'],
                'has_bulk_stock' => $stockInfo['has_bulk_stock'],
                'packaging_breakdown' => $stockInfo['packaging_breakdown'] ?? [],
                'selling_price' => $sellingPrice,
                'sell_per_piece' => $sellPerPiece,
                'packaging_prices' => $packagingPrices,
                'has_multi_packaging' => count($packagingPrices) > 1,
                'cost_price' => $costPrice,
                'has_price' => collect($packagingPrices)->contains(fn ($p) => $p['selling_price'] > 0) || $costPrice > 0,
                'holding_value' => $holdingValue,
                'expected_revenue' => $holdingValue,
                'cost_holding_value' => $costHoldingValue,
                'margin_value' => $marginValue,
                'expected_profit' => $marginValue,
                'margin_percent' => $marginPercent,
                'is_low_stock' => $isLow,
                'status_color' => $isLow ? 'warning' : 'success',
                'history_url' => route('items.history', $item->id),
            ];
        });

        $categoryFilters = $stockItems
            ->unique(fn ($item) => $item['category_slug'].'|'.$item['business_type_key'])
            ->map(fn ($item) => [
                'name' => $item['category'],
                'slug' => $item['category_slug'],
                'business_type_key' => $item['business_type_key'],
            ])
            ->sortBy('name')
            ->values();

        $stats = [
            'total_items' => $stockItems->count(),
            'low_stock' => $stockItems->where('is_low_stock', true)->count(),
        ];

        $totalValue = $stockItems->sum('holding_value');
        $totalCostValue = $stockItems->sum('cost_holding_value');
        $totalMargin = $totalValue - $totalCostValue;
        $totalExpectedRevenue = $totalValue;
        $totalExpectedProfit = $totalMargin;

        $groupedByCategory = $stockItems
            ->groupBy('category')
            ->sortKeys();

        if ($categoryFilter === 'low_stock') {
            $stockItems = $stockItems->where('is_low_stock', true)->values();
        } elseif ($categoryFilter !== '' && $categoryFilter !== 'all') {
            $stockItems = $stockItems
                ->where('category_slug', Str::slug($categoryFilter))
                ->values();
        }

        if ($paginate) {
            $perPage = 24;
            $page = max(1, (int) request('page', 1));
            $filteredTotal = $stockItems->count();
            $stockItems = new LengthAwarePaginator(
                $stockItems->forPage($page, $perPage)->values(),
                $filteredTotal,
                $perPage,
                $page,
                [
                    'path' => request()->url(),
                    'query' => request()->except('page'),
                ]
            );
        }

        $generatedAt = now();
        $generatedBy = $user->name;
        $activeCategoryFilter = $categoryFilter !== '' ? $categoryFilter : 'all';
        $stockSearch = $search;

        return compact(
            'stockItems',
            'categoryFilters',
            'businessTypes',
            'multiBusiness',
            'stats',
            'lowStockThreshold',
            'totalValue',
            'totalCostValue',
            'totalMargin',
            'totalExpectedRevenue',
            'totalExpectedProfit',
            'canViewValue',
            'activeCategoryFilter',
            'stockSearch',
            'activeBranchName',
            'branchFilterId',
            'viewingAllBranches',
            'groupedByCategory',
            'business',
            'generatedAt',
            'generatedBy',
        );
    }

    public function renderPdf(array $report): string
    {
        $html = view('items.stock-export-pdf', $report)->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    public function renderExcel(array $report): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('stock.export.sheet_title'));

        $lastCol = 'F';
        $business = $report['business'];
        $grouped = $report['groupedByCategory'] ?? collect();
        $stats = $report['stats'] ?? ['total_items' => 0, 'low_stock' => 0];

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($business->name));
        $this->styleHeaderBand($sheet, "A1:{$lastCol}1", 16);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', __('stock.export.report_title'));
        $this->styleHeaderBand($sheet, "A2:{$lastCol}2", 12);

        $sheet->mergeCells('A3:C3');
        $sheet->setCellValue('A3', __('stock.export.branch_label', ['branch' => $report['activeBranchName'] ?? __('stock.export.all_branches')]));
        $sheet->mergeCells('D3:E3');
        $sheet->setCellValue('D3', __('stock.export.date_label', ['date' => $report['generatedAt']->format('d M Y H:i')]));
        $sheet->setCellValue('F3', __('stock.export.prepared_by', ['name' => $report['generatedBy'] ?? '']));
        $sheet->getStyle("A3:{$lastCol}3")->getFont()->setSize(10)->setItalic(true);

        $sheet->setCellValue('A5', __('stock.stats.total_items'));
        $sheet->setCellValue('B5', $stats['total_items']);
        $sheet->setCellValue('C5', __('stock.stats.low_stock_items'));
        $sheet->setCellValue('D5', $stats['low_stock']);
        $sheet->setCellValue('E5', __('stock.stats.expected_revenue'));
        $sheet->setCellValue('F5', (float) ($report['totalExpectedRevenue'] ?? 0));
        $sheet->getStyle('A5')->getFont()->setBold(true);
        $sheet->getStyle('C5')->getFont()->setBold(true);
        $sheet->getStyle('E5')->getFont()->setBold(true);
        $sheet->getStyle('F5')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('F5')->getFont()->setBold(true)->getColor()->setARGB(self::ACCENT);
        $sheet->getStyle('A5:F5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8F5F5');

        $headers = [
            'A' => __('stock.export.col_item'),
            'B' => __('stock.export.col_stock'),
            'C' => __('stock.export.col_selling_methods'),
            'D' => __('stock.export.col_buying_price'),
            'E' => __('stock.export.col_selling_price'),
            'F' => __('stock.export.col_expected_revenue'),
        ];

        $headerRow = 7;
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}{$headerRow}", $label);
        }
        $this->styleTableHeader($sheet, "A{$headerRow}:{$lastCol}{$headerRow}");

        $row = $headerRow + 1;
        $valueRows = [];
        $categoryHeaderRows = [];
        $subtotalRows = [];
        $lowStockRows = [];
        $dataStartRow = $row;

        foreach ($grouped as $categoryName => $categoryItems) {
            $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
            $sheet->setCellValue("A{$row}", strtoupper($categoryName));
            $categoryHeaderRows[] = $row;
            $categoryStartRow = $row + 1;
            $row++;

            foreach ($categoryItems as $item) {
                $packRows = collect($item['packaging_prices'] ?? []);
                $sellingMethods = $packRows->map(function ($pack) {
                    $name = (string) ($pack['name'] ?? 'Unit');
                    $qty = max(1, (int) ($pack['quantity_per_unit'] ?? 1));
                    $price = number_format((float) ($pack['selling_price'] ?? 0), 0);

                    return $qty > 1
                        ? "{$name} ({$qty}): {$price}"
                        : "{$name}: {$price}";
                })->implode(' | ');

                if ($sellingMethods === '') {
                    $sellingMethods = ($item['unit'] ?? 'Unit').': '.number_format((float) ($item['selling_price'] ?? 0), 0);
                }

                $sheet->setCellValue("A{$row}", $item['name']);
                $sheet->setCellValue("B{$row}", $item['stock_display']);
                $sheet->setCellValue("C{$row}", $sellingMethods);
                $sheet->setCellValue("D{$row}", (float) ($item['cost_price'] ?? 0));
                $sheet->setCellValue("E{$row}", (float) ($item['selling_price'] ?? 0));
                $sheet->setCellValue("F{$row}", (float) ($item['expected_revenue'] ?? $item['holding_value'] ?? 0));
                $valueRows[] = $row;

                if (! empty($item['is_low_stock'])) {
                    $lowStockRows[] = $row;
                }

                $row++;
            }

            $categoryEndRow = $row - 1;
            if ($categoryEndRow >= $categoryStartRow) {
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("A{$row}", __('stock.export.category_subtotal', ['category' => $categoryName]));
                $sheet->setCellValue("F{$row}", "=SUM(F{$categoryStartRow}:F{$categoryEndRow})");
                $subtotalRows[] = $row;
                $row++;
            }
        }

        $grandTotalRow = null;
        if ($valueRows !== []) {
            $firstValueRow = min($valueRows);
            $lastValueRow = max($valueRows);
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", __('stock.export.grand_total'));
            $sheet->setCellValue("F{$row}", "=SUM(F{$firstValueRow}:F{$lastValueRow})");
            $grandTotalRow = $row;
        }

        $dataEndRow = max($dataStartRow, $row);
        if ($valueRows !== []) {
            $sheet->getStyle("A{$dataStartRow}:{$lastCol}{$dataEndRow}")
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFDDDDDD');
            $sheet->getStyle("A{$dataStartRow}:{$lastCol}{$dataEndRow}")
                ->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getStyle("C{$dataStartRow}:C{$dataEndRow}")
                ->getAlignment()->setWrapText(true);
        }

        foreach ($categoryHeaderRows as $categoryRow) {
            $this->styleCategoryRow($sheet, "A{$categoryRow}:{$lastCol}{$categoryRow}");
        }
        foreach ($subtotalRows as $subtotalRow) {
            $this->styleSubtotalRow($sheet, "A{$subtotalRow}:{$lastCol}{$subtotalRow}");
        }
        foreach ($lowStockRows as $lowRow) {
            $sheet->getStyle("A{$lowRow}:{$lastCol}{$lowRow}")
                ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::LOW_STOCK_BG);
            $sheet->getStyle("A{$lowRow}:{$lastCol}{$lowRow}")
                ->getFont()->getColor()->setARGB('FF856404');
        }
        if ($grandTotalRow !== null) {
            $this->styleGrandTotalRow($sheet, "A{$grandTotalRow}:{$lastCol}{$grandTotalRow}");
        }

        $widths = [
            'A' => 40,
            'B' => 18,
            'C' => 42,
            'D' => 14,
            'E' => 14,
            'F' => 18,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->getStyle("D{$headerRow}:F{$dataEndRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->freezePane('A'.($headerRow + 1));

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    public function filename(string $extension): string
    {
        return 'stock-report-'.now()->format('Ymd-His').'.'.$extension;
    }

    private function styleHeaderBand($sheet, string $range, int $size): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->setSize($size)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::ACCENT);
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension((int) filter_var($range, FILTER_SANITIZE_NUMBER_INT))->setRowHeight($size + 14);
    }

    private function styleTableHeader($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::ACCENT);
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF333333');
    }

    private function styleCategoryRow($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::CATEGORY_BG);
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF333333');
    }

    private function styleDataRow($sheet, string $range, string $fill, bool $isLow): void
    {
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($fill);
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFDDDDDD');
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        if ($isLow) {
            $sheet->getStyle($range)->getFont()->getColor()->setARGB('FF856404');
        }
    }

    private function styleSubtotalRow($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF0F0F0');
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF333333');
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    private function styleGrandTotalRow($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB(self::ACCENT);
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FF333333');
    }

    /**
     * Expected revenue/cost if stock is sold using largest packs first, then loose pieces.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\ItemPackaging>  $packagingModels
     * @return array{0: float, 1: float}
     */
    private function expectedValueFromStock(Item $item, float $pieces, array $packagingPrices, Collection $packagingModels): array
    {
        if ($pieces <= 0 || $packagingPrices === []) {
            return [0.0, 0.0];
        }

        $costService = app(SaleItemCostService::class);

        if (count($packagingPrices) <= 1) {
            $p = $packagingPrices[0];
            $qpu = max(1, (int) $p['quantity_per_unit']);
            $model = $packagingModels->first();
            $sellPerPiece = (float) ($p['selling_price'] ?? 0) / $qpu;
            $revenue = $pieces * $sellPerPiece;
            $costPerPiece = $costService->costPerPiece($item, $model, $revenue);

            return [
                round($revenue, 2),
                round($pieces * $costPerPiece, 2),
            ];
        }

        $remaining = $pieces;
        $revenue = 0.0;
        $cost = 0.0;

        foreach (collect($packagingPrices)->sortByDesc('quantity_per_unit')->values() as $pkgPrice) {
            $qpu = max(1, (int) $pkgPrice['quantity_per_unit']);
            if ($qpu <= 1) {
                continue;
            }

            $model = $packagingModels->first(fn ($p) => (int) $p->quantity_per_unit === $qpu);
            $count = (int) floor($remaining / $qpu);
            if ($count <= 0) {
                continue;
            }

            $revenue += $count * (float) ($pkgPrice['selling_price'] ?? 0);
            $cost += $count * (float) ($model?->cost_price ?? 0);
            $remaining -= $count * $qpu;
        }

        if ($remaining > 0) {
            $pieceRow = collect($packagingPrices)->firstWhere('quantity_per_unit', 1) ?? $packagingPrices[0];
            $pieceQpu = max(1, (int) ($pieceRow['quantity_per_unit'] ?? 1));
            $pieceModel = $packagingModels->first(fn ($p) => (int) $p->quantity_per_unit === 1)
                ?? $packagingModels->first();
            $sellPerPiece = (float) ($pieceRow['selling_price'] ?? 0) / $pieceQpu;
            $looseRevenue = $remaining * $sellPerPiece;
            $costPerPiece = $costService->costPerPiece($item, $pieceModel, $looseRevenue);
            $revenue += $looseRevenue;
            $cost += $remaining * $costPerPiece;
        }

        return [round($revenue, 2), round($cost, 2)];
    }
}
