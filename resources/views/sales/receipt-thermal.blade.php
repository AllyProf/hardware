@php
    $business = Auth::user()->business ?? $sale->business;
    $balanceDue = max(0, (float) $sale->total_amount - (float) $sale->amount_paid);
    $changeAmount = ($sale->payment_status === 'paid' && (float) $sale->amount_paid > (float) $sale->total_amount)
        ? (float) $sale->amount_paid - (float) $sale->total_amount
        : 0;
    $paymentMethods = $sale->payments->pluck('payment_method')->unique()->filter();
    $paymentMethodLabel = $paymentMethods->count() > 1
        ? $paymentMethods->map(fn ($m) => ucfirst(str_replace('_', ' ', $m)))->implode('+')
        : ($sale->payment_method ? ucfirst(str_replace('_', ' ', $sale->payment_method)) : '—');
    $qtyFmt = fn ($q) => rtrim(rtrim(number_format((float) $q, 2, '.', ''), '0'), '.') ?: '0';
    $saleDateLabel = \Carbon\Carbon::parse($sale->sale_date ?? $sale->created_at)->format('d/m/Y')
        .($sale->created_at ? ' '.$sale->created_at->format('H:i') : '');
    $autoPrint = request()->boolean('print');
    $backUrl = route('sales.index');
    $watermarkLabel = match ($sale->payment_status) {
        'paid' => 'PAID',
        'cancelled' => 'CANCELLED',
        'partial' => 'PARTIAL PAID',
        'debt' => 'UNPAID',
        default => 'UNPAID',
    };
    $watermarkClass = match ($sale->payment_status) {
        'paid' => 'wm-paid',
        'cancelled' => 'wm-cancelled',
        'partial' => 'wm-partial',
        default => 'wm-unpaid',
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $sale->reference_no }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0 5mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #f0f0f0;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.4;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            gap: 8px;
            justify-content: center;
            flex-wrap: wrap;
            padding: 10px;
            background: #1e3a5f;
        }
        .toolbar a,
        .toolbar button {
            appearance: none;
            border: 0;
            border-radius: 6px;
            padding: 8px 14px;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            color: #fff;
            background: #2563eb;
        }
        .toolbar a.secondary { background: #64748b; }
        .receipt {
            position: relative;
            width: 68mm;
            max-width: 100%;
            margin: 12px auto;
            padding: 4mm 4mm 6mm;
            background: #fff;
            box-shadow: 0 1px 6px rgba(0,0,0,.12);
            overflow: visible;
        }
        .receipt-watermark {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 1;
            overflow: hidden;
        }
        .receipt-watermark span {
            font-size: 28px;
            font-weight: 900;
            letter-spacing: 0.06em;
            line-height: 1;
            transform: rotate(-28deg);
            border: 2px solid currentColor;
            padding: 5px 10px;
            border-radius: 4px;
            opacity: 0.35;
            white-space: nowrap;
            text-transform: uppercase;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .receipt-watermark.wm-paid span { color: #111; }
        .receipt-watermark.wm-unpaid span { color: #111; }
        .receipt-watermark.wm-partial span { color: #111; }
        .receipt-watermark.wm-cancelled span { color: #111; }
        .receipt-body { position: relative; z-index: 2; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 800; }
        .shop-name {
            font-size: 19px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .02em;
            margin: 0 0 3px;
            word-break: break-word;
        }
        .muted { color: #000; font-weight: 600; }
        .sep {
            border: 0;
            border-top: 1.5px dashed #000;
            margin: 7px 0;
        }
        .sep-double {
            border: 0;
            border-top: 2px solid #000;
            margin: 7px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: flex-start;
            min-width: 0;
        }
        .row > * { min-width: 0; }
        .info-row { margin: 1px 0; }
        .info-row .label { font-weight: 600; }
        .info-row .value { font-weight: 800; text-align: right; word-break: break-word; }
        .item-head {
            font-size: 12px;
            font-weight: 900;
            text-transform: uppercase;
            border-bottom: 1.5px solid #000;
            padding-bottom: 3px;
            margin-bottom: 4px;
        }
        .item-line { padding: 3px 0; border-bottom: 1px dotted #000; }
        .item-line:last-child { border-bottom: 0; }
        .item-name {
            flex: 1;
            font-weight: 800;
            word-break: break-word;
        }
        .item-meta {
            padding-left: 4px;
            word-break: break-word;
        }
        .totals .row { margin: 3px 0; }
        .totals .grand {
            font-size: 17px;
            font-weight: 900;
            margin: 2px 0 5px;
        }
        .status {
            display: inline-block;
            margin-top: 5px;
            padding: 2px 10px;
            border: 2px solid #000;
            font-weight: 900;
            font-size: 13px;
            letter-spacing: .08em;
        }
        .footer {
            margin-top: 8px;
            font-size: 12px;
        }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none !important; }
            .receipt {
                width: auto;
                max-width: none;
                margin: 0;
                padding: 2mm 0 8mm;
                box-shadow: none;
                overflow: hidden;
            }
            .receipt-watermark {
                display: flex !important;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print receipt</button>
        <a class="secondary" href="{{ $backUrl }}">Back to sales</a>
    </div>

    <div class="receipt" id="thermal-receipt">
        <div class="receipt-watermark {{ $watermarkClass }}" aria-hidden="true">
            <span>{{ $watermarkLabel }}</span>
        </div>
        <div class="receipt-body">
        <div class="center">
            <p class="shop-name">{{ $business->name ?? 'Receipt' }}</p>
            @if(!empty($business->address))
                <div class="muted">{{ $business->address }}</div>
            @endif
            @if(!empty($business->phone))
                <div class="muted">Tel: {{ $business->phone }}</div>
            @endif
            @if(!empty($business->tin_number))
                <div class="muted">TIN: {{ $business->tin_number }}</div>
            @endif
            <div class="status">{{ $watermarkLabel }}</div>
        </div>

        <hr class="sep">

        <div class="row info-row"><span class="label">Receipt</span><span class="value">{{ $sale->reference_no }}</span></div>
        <div class="row info-row"><span class="label">Date</span><span class="value">{{ $saleDateLabel }}</span></div>
        <div class="row info-row"><span class="label">Cashier</span><span class="value">{{ $sale->user->name ?? '—' }}</span></div>
        <div class="row info-row"><span class="label">Customer</span><span class="value">{{ $sale->customer_name ?: 'Walk-in' }}</span></div>
        @if($sale->customer_phone)
            <div class="row info-row"><span class="label">Phone</span><span class="value">{{ $sale->customer_phone }}</span></div>
        @endif
        <div class="row info-row"><span class="label">Payment</span><span class="value">{{ $paymentMethodLabel }}</span></div>

        <hr class="sep">

        <div class="row item-head">
            <span>Item</span>
            <span>Amount</span>
        </div>
        @foreach($sale->items as $item)
            @php
                $name = $item->service_id
                    ? ($item->line_description ?: $item->service?->name ?? 'Service')
                    : ($item->item->name ?? 'Item');
                if (! $item->service_id && $item->itemPackaging?->packagingType?->name) {
                    $name .= ' ('.$item->itemPackaging->packagingType->name.')';
                }
            @endphp
            <div class="item-line">
                <div class="item-name">{{ $name }}</div>
                <div class="row">
                    <div class="item-meta">{{ $qtyFmt($item->quantity) }} x {{ money($item->unit_price, false) }}</div>
                    <div class="item-meta bold">{{ money($item->subtotal, false) }}</div>
                </div>
            </div>
        @endforeach

        <hr class="sep-double">

        <div class="totals">
            <div class="row grand">
                <span>TOTAL</span>
                <span>{{ money($sale->total_amount) }}</span>
            </div>
            <div class="row">
                <span>Paid</span>
                <span>{{ money($sale->amount_paid) }}</span>
            </div>
            @if($balanceDue > 0 && $sale->payment_status !== 'cancelled')
                <div class="row bold">
                    <span>Balance</span>
                    <span>{{ money($balanceDue) }}</span>
                </div>
                @if($sale->due_date)
                    <div class="row muted">
                        <span>Due</span>
                        <span>{{ \Carbon\Carbon::parse($sale->due_date)->format('d/m/Y') }}</span>
                    </div>
                @endif
            @endif
            @if($changeAmount > 0)
                <div class="row">
                    <span>Change</span>
                    <span>{{ money($changeAmount) }}</span>
                </div>
            @endif
        </div>

        @if($sale->payments->isNotEmpty())
            <hr class="sep">
            @foreach($sale->payments as $payment)
                <div class="row muted">
                    <span>{{ \Carbon\Carbon::parse($payment->created_at)->format('d/m H:i') }} {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</span>
                    <span>{{ money($payment->amount, false) }}</span>
                </div>
                @if($payment->transaction_reference)
                    <div class="muted">Ref: {{ $payment->transaction_reference }}</div>
                @endif
            @endforeach
        @endif

        <hr class="sep">
        <div class="center footer">
            <div class="bold">Thank you!</div>
            <div>{{ now()->format('d/m/Y H:i') }}</div>
        </div>
        </div>
    </div>

    @if($autoPrint)
    <script>
        (function () {
            var backUrl = @json($backUrl);
            var printed = false;
            function goBack() {
                if (printed) return;
                printed = true;
                window.location.href = backUrl;
            }
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 250);
            });
            window.addEventListener('afterprint', goBack);
            // Fallback if afterprint is skipped (some Bluetooth print drivers)
            setTimeout(goBack, 12000);
        })();
    </script>
    @endif
</body>
</html>
