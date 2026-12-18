@extends('layouts.app')

@section('title', 'Create Invoice')

@section('styles')
<style>
  .invoice-create-page .ic-title-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }

  @media (max-width: 991.98px) {
    .invoice-create-page { overflow-x: hidden; max-width: 100%; padding-bottom: 88px; }
    .invoice-create-page .app-title { display: none !important; }
    .invoice-create-page .ic-title-actions { display: none !important; }
    .invoice-create-page .tile {
      background: transparent;
      box-shadow: none;
      border: 0;
      padding: 0;
    }
    .invoice-create-page .table-responsive { overflow: visible; }
    .invoice-create-page #linesTable { border: none; margin-bottom: 0; }
    .invoice-create-page #linesTable thead { display: none; }
    .invoice-create-page #linesTable tbody tr.line-row {
      display: block;
      position: relative;
      border: 1px solid #e5e7eb;
      border-radius: 12px;
      margin-bottom: 12px;
      padding: 12px 44px 12px 12px;
      background: #fff;
      box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .invoice-create-page #linesTable tbody td {
      display: block;
      width: 100% !important;
      border: none !important;
      padding: 8px 0 !important;
      text-align: left !important;
    }
    .invoice-create-page #linesTable tbody td[data-label]:not([data-label=""])::before {
      content: attr(data-label);
      display: block;
      font-size: 0.72rem;
      text-transform: uppercase;
      color: #6c757d;
      font-weight: 600;
      letter-spacing: 0.02em;
      margin-bottom: 4px;
    }
    .invoice-create-page #linesTable tbody td.line-total {
      font-size: 1.05rem;
      padding-top: 4px !important;
    }
    .invoice-create-page #linesTable tbody td.ic-line-actions {
      position: absolute;
      top: 8px;
      right: 8px;
      width: auto !important;
      padding: 0 !important;
      margin: 0 !important;
      border: none !important;
    }
    .invoice-create-page #linesTable tbody td.ic-line-actions .btn {
      width: 32px;
      height: 32px;
      padding: 0;
      border-radius: 50%;
      line-height: 32px;
    }
    .invoice-create-page #linesTable tbody td.ic-line-actions .btn::after { content: none !important; }
    .invoice-create-page #linesTable tbody td.ic-line-actions .remove-line:disabled {
      visibility: hidden;
    }
    .invoice-create-page #linesTable tfoot tr {
      display: flex !important;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      border: 1px solid #e5e7eb;
      border-radius: 12px;
      padding: 14px 16px;
      background: #fff;
      margin: 4px 0 12px;
    }
    .invoice-create-page #linesTable tfoot td {
      display: block;
      border: none !important;
      padding: 0 !important;
    }
    .invoice-create-page #linesTable tfoot td.ic-total-label {
      font-size: 0.78rem;
      font-weight: 700;
      text-transform: uppercase;
      color: #6c757d;
      margin: 0;
      flex: 1;
      text-align: left !important;
    }
    .invoice-create-page #linesTable tfoot td.ic-total-value {
      font-size: 1.2rem;
      text-align: right !important;
      white-space: nowrap;
    }
    .invoice-create-page #linesTable tfoot td.ic-total-spacer { display: none; }
    .invoice-create-page .select2-container { width: 100% !important; }
    .invoice-create-page #addLineBtn {
      width: 100%;
      display: block;
      min-height: 42px;
      border-radius: 10px;
      font-weight: 700;
    }
    .invoice-create-page .ic-submit-wrap {
      position: sticky;
      bottom: calc(64px + env(safe-area-inset-bottom, 0px));
      z-index: 30;
      text-align: center !important;
      background: #f4f6f9;
      padding: 8px 0 4px;
      margin: 0 -4px;
    }
    .invoice-create-page .ic-submit-wrap .btn {
      width: 100%;
      min-height: 48px;
      border-radius: 12px;
      font-weight: 700;
    }
    .invoice-create-page #sendViaBox { border-radius: 12px; }
    .invoice-create-page #sendViaBox .d-flex { display: block !important; }
    .invoice-create-page #sendViaBox label { display: block; width: 100%; padding: 8px 0; }
    .invoice-create-page #sendViaHint { display: none; }
  }
</style>
@endsection

@section('content')
@php
  $multiBusiness = count($businessTypes ?? []) > 1;
@endphp
<div class="invoice-create-page">
<div class="app-title">
  <div>
    <h1><i class="fa fa-file-text-o"></i> Create Invoice</h1>
    <p>Create the invoice first — record payment later from the Invoices list (payment methods are in Settings)</p>
    <div class="ic-title-actions d-print-none">
      <a href="{{ route('invoices.index') }}" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> Back to Invoices</a>
    </div>
  </div>
  <ul class="app-breadcrumb breadcrumb">
    @include('layouts.partials._breadcrumb_manual')
    <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
    <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">{{ __('menu.invoices') }}</a></li>
    <li class="breadcrumb-item active">{{ __('page_manual.screens.invoices_create.title') }}</li>
  </ul>
</div>

@if($openShift ?? false)
<div class="alert alert-success py-2 mb-3">
  <i class="fa fa-clock-o"></i> Shift #{{ $openShift->id }} is open.
</div>
@endif

<div class="row">
  <div class="col-md-12">
    <div class="tile">
      <form action="{{ route('invoices.store') }}" method="POST" id="invoiceForm">
        @csrf
        <div class="row mb-4">
          <div class="col-12 col-md-3 mb-3 mb-md-0">
            <label class="font-weight-bold">Invoice Date</label>
            <input type="date" name="sale_date" class="form-control" value="{{ old('sale_date', date('Y-m-d')) }}" required>
          </div>
          <div class="col-12 col-md-9">
            <label class="font-weight-bold">Customer</label>
            <select name="customer_id" id="customerSelect" class="form-control">
              <option value="">Walk-in / enter manually below</option>
                @foreach($customers as $customer)
                <option value="{{ $customer->id }}" data-name="{{ e($customer->name) }}" data-phone="{{ e($customer->phone ?? '') }}" data-email="{{ e($customer->email ?? '') }}"
                  {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                  {{ $customer->name }}@if($customer->phone) — {{ $customer->phone }}@endif
                </option>
                @endforeach
            </select>
            <div class="row mt-2" id="manualCustomerFields">
              <div class="col-12 col-md-4 mb-2 mb-md-0">
                <input type="text" name="customer_name" id="customerName" class="form-control" placeholder="Customer name (optional)" value="{{ old('customer_name') }}">
              </div>
              <div class="col-12 col-md-4 mb-2 mb-md-0">
                @include('partials.phone-country-input', ['id' => 'customerPhone', 'name' => 'customer_phone', 'combined' => true, 'value' => old('customer_phone'), 'placeholder' => 'Phone for SMS'])
              </div>
              <div class="col-12 col-md-4">
                <input type="email" name="customer_email" id="customerEmail" class="form-control" placeholder="Email for invoice attachment" value="{{ old('customer_email') }}">
              </div>
            </div>
            <div class="mt-3 p-3 border rounded" id="sendViaBox" style="background:#fafafa;">
              <label class="font-weight-bold d-block mb-2">Send invoice list via</label>
              @php $sendVia = old('send_via', 'email'); @endphp
              <div class="d-flex flex-wrap" style="gap:12px 20px;">
                <label class="mb-0 font-weight-normal">
                  <input type="radio" name="send_via" value="none" {{ $sendVia === 'none' ? 'checked' : '' }}> Don’t send now
                </label>
                <label class="mb-0 font-weight-normal">
                  <input type="radio" name="send_via" value="whatsapp" {{ $sendVia === 'whatsapp' ? 'checked' : '' }}> WhatsApp
                </label>
                <label class="mb-0 font-weight-normal">
                  <input type="radio" name="send_via" value="email" {{ $sendVia === 'email' ? 'checked' : '' }}> Email
                </label>
                <label class="mb-0 font-weight-normal">
                  <input type="radio" name="send_via" value="both" {{ $sendVia === 'both' ? 'checked' : '' }}> WhatsApp and Email
                </label>
              </div>
              <small class="text-muted d-block mt-2" id="sendViaHint">Choose how to send the item list after this invoice is created.</small>
            </div>
          </div>
        </div>

        <h5 class="mb-2"><i class="fa fa-list"></i> Line Items</h5>
        @if($multiBusiness)
        <p class="text-muted small mb-3">
          For each line, first choose <strong>which business</strong> (e.g. Spare Parts or Grocery), then pick the item.
          You can mix different businesses on the same invoice.
        </p>
        @endif

        <div class="table-responsive">
          <table class="table table-bordered" id="linesTable">
            <thead class="thead-light">
              <tr>
                @if($multiBusiness)
                <th style="width:22%">Business</th>
                <th style="width:30%">Item</th>
                @else
                <th style="width:40%">Item</th>
                @endif
                <th style="width:12%">Qty</th>
                <th style="width:18%">Unit Price</th>
                <th style="width:18%">Line Total</th>
                <th style="width:12%"></th>
              </tr>
            </thead>
            <tbody id="linesBody">
              <tr class="line-row">
                @if($multiBusiness)
                <td data-label="Business">
                  <select class="form-control line-business-type" required>
                    <option value="">Select business...</option>
                    @foreach($businessTypes as $type)
                      <option value="{{ $type['key'] }}">{{ $type['label'] }}</option>
                    @endforeach
                  </select>
                </td>
                @endif
                <td data-label="Item">
                  <select name="items[0][id]" class="form-control item-select" {{ $multiBusiness ? 'disabled' : 'required' }}>
                    <option value="">Select item...</option>
                    @if(!$multiBusiness)
                      @foreach($catalogItems as $item)
                        <option value="{{ $item['id'] }}" data-price="{{ $item['price'] }}" data-stock="{{ $item['stock'] }}">
                          {{ $item['name'] }} ({{ $item['sku'] }}) — {{ money($item['price']) }} · Stock: {{ $item['stock'] }}
                        </option>
                      @endforeach
                    @endif
                  </select>
                </td>
                <td data-label="Quantity"><input type="number" name="items[0][qty]" class="form-control qty-input" min="1" value="1" required></td>
                <td data-label="Unit Price"><input type="number" name="items[0][price]" class="form-control price-input" min="0" step="0.01" required></td>
                <td class="line-total align-middle font-weight-bold text-right" data-label="Line Total">0</td>
                <td class="text-center align-middle ic-line-actions" data-label="">
                  <button type="button" class="btn btn-sm btn-danger remove-line" disabled><i class="fa fa-trash"></i></button>
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="{{ $multiBusiness ? 4 : 3 }}" class="text-right font-weight-bold ic-total-label">Invoice Total:</td>
                <td class="font-weight-bold text-right text-success ic-total-value" id="invoiceTotal">TZS 0</td>
                <td class="ic-total-spacer"></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <button type="button" class="btn btn-outline-primary btn-sm mb-3" id="addLineBtn"><i class="fa fa-plus"></i> Add Line</button>

        <div class="form-group">
          <label class="font-weight-bold">Notes (optional)</label>
          <textarea name="notes" class="form-control" rows="2" placeholder="Payment terms, delivery notes, etc.">{{ old('notes') }}</textarea>
        </div>

        <div class="text-right mt-3 ic-submit-wrap">
          <button type="submit" class="btn btn-primary btn-lg" id="submitBtn" disabled>
            <i class="fa fa-save"></i> Create Invoice
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
</div>
@endsection

@section('scripts')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
(function () {
  const catalogOptions = @json($catalogItems);
  const businessTypes = @json($businessTypes ?? []);
  const multiBusiness = @json($multiBusiness);
  let lineIndex = 1;

  function businessTypeOptionsHtml() {
    let html = '<option value="">Select business...</option>';
    businessTypes.forEach(function (type) {
      html += '<option value="' + type.key + '">' + type.label + '</option>';
    });
    return html;
  }

  function itemOptionsForType(typeKey) {
    let html = '<option value="">Select item...</option>';
    const items = typeKey
      ? catalogOptions.filter(function (item) { return String(item.business_type_key) === String(typeKey); })
      : catalogOptions;

    items.forEach(function (item) {
      html += '<option value="' + item.id + '" data-price="' + item.price + '" data-stock="' + item.stock + '">'
        + item.name + ' (' + item.sku + ') — TZS ' + Number(item.price).toLocaleString() + ' · Stock: ' + item.stock
        + '</option>';
    });

    return html;
  }

  function initItemSelect($select) {
    if ($select.hasClass('select2-hidden-accessible')) {
      $select.select2('destroy');
    }
    $select.select2({ width: '100%', placeholder: 'Select item...' });
  }

  function refreshRowItems($row, preserveSelection) {
    const typeKey = multiBusiness ? ($row.find('.line-business-type').val() || '') : '';
    const $itemSelect = $row.find('.item-select');
    const previous = preserveSelection ? $itemSelect.val() : '';

    $itemSelect.html(itemOptionsForType(typeKey));

    if (multiBusiness) {
      const enabled = !!typeKey;
      $itemSelect.prop('disabled', !enabled);
      $itemSelect.prop('required', enabled);
    }

    initItemSelect($itemSelect);

    if (previous && $itemSelect.find('option[value="' + previous + '"]').length) {
      $itemSelect.val(previous).trigger('change');
    } else {
      $itemSelect.val('').trigger('change');
      $row.find('.price-input').val('');
      $row.find('.line-total').text(formatMoney(0));
    }
  }

  function formatMoney(n) {
    return 'TZS ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 });
  }

  function recalcRow($row) {
    const qty = parseFloat($row.find('.qty-input').val()) || 0;
    const price = parseFloat($row.find('.price-input').val()) || 0;
    const total = qty * price;
    $row.find('.line-total').text(formatMoney(total));
    recalcInvoice();
  }

  function recalcInvoice() {
    let sum = 0;
    let valid = false;
    $('#linesBody .line-row').each(function () {
      const $row = $(this);
      const itemId = $row.find('.item-select').val();
      const qty = parseFloat($row.find('.qty-input').val()) || 0;
      const price = parseFloat($row.find('.price-input').val()) || 0;
      const businessOk = !multiBusiness || !!$row.find('.line-business-type').val();

      if (businessOk && itemId && qty > 0 && price >= 0) {
        valid = true;
        sum += qty * price;
      }
    });
    $('#invoiceTotal').text(formatMoney(sum));
    $('#submitBtn').prop('disabled', !valid);
  }

  function bindRow($row) {
    $row.find('.line-business-type').on('change', function () {
      refreshRowItems($row, false);
      recalcInvoice();
    });

    $row.find('.item-select').on('change', function () {
      const price = $(this).find(':selected').data('price');
      if (price !== undefined) {
        $row.find('.price-input').val(price);
      }
      recalcRow($row);
    });

    $row.find('.qty-input, .price-input').on('input', function () {
      recalcRow($row);
    });

    $row.find('.remove-line').on('click', function () {
      if ($('#linesBody .line-row').length > 1) {
        $row.remove();
        updateRemoveButtons();
        recalcInvoice();
      }
    });
  }

  function updateRemoveButtons() {
    const rows = $('#linesBody .line-row');
    rows.find('.remove-line').prop('disabled', rows.length <= 1);
  }

  $('#addLineBtn').on('click', function () {
    const idx = lineIndex++;
    let rowHtml = '<tr class="line-row">';

    if (multiBusiness) {
      rowHtml += '<td data-label="Business"><select class="form-control line-business-type" required>' + businessTypeOptionsHtml() + '</select></td>';
      rowHtml += '<td data-label="Item"><select name="items[' + idx + '][id]" class="form-control item-select" disabled><option value="">Select item...</option></select></td>';
    } else {
      rowHtml += '<td data-label="Item"><select name="items[' + idx + '][id]" class="form-control item-select" required>' + itemOptionsForType('') + '</select></td>';
    }

    rowHtml += '<td data-label="Quantity"><input type="number" name="items[' + idx + '][qty]" class="form-control qty-input" min="1" value="1" required></td>'
      + '<td data-label="Unit Price"><input type="number" name="items[' + idx + '][price]" class="form-control price-input" min="0" step="0.01" required></td>'
      + '<td class="line-total align-middle font-weight-bold text-right" data-label="Line Total">' + formatMoney(0) + '</td>'
      + '<td class="text-center align-middle ic-line-actions" data-label=""><button type="button" class="btn btn-sm btn-danger remove-line"><i class="fa fa-trash"></i></button></td>'
      + '</tr>';

    const $row = $(rowHtml);
    $('#linesBody').append($row);
    initItemSelect($row.find('.item-select'));
    bindRow($row);
    updateRemoveButtons();
    recalcInvoice();
  });

  $('#customerSelect').select2({ width: '100%', placeholder: 'Select customer or walk-in' }).on('change', function () {
    const $opt = $(this).find(':selected');
    if ($opt.val()) {
      $('#customerName').val($opt.data('name') || '');
      window.phoneCountryInput.set('#customerPhone', String($opt.data('phone') || ''));
      $('#customerEmail').val($opt.data('email') || '');
    }
    syncSendViaFields();
  });

  function selectedSendVia() {
    return String($('input[name="send_via"]:checked').val() || 'email');
  }

  function inferSendViaFromFields() {
    const email = String($('#customerEmail').val() || '').trim();
    const phone = String($('#customerPhone').val() || '').replace(/\D/g, '');
    let via = 'none';
    if (email && phone.length >= 9) via = 'both';
    else if (email) via = 'email';
    else if (phone.length >= 9) via = 'whatsapp';
    $('input[name="send_via"][value="' + via + '"]').prop('checked', true);
    syncSendViaFields();
  }

  function syncSendViaFields() {
    const via = selectedSendVia();
    const needPhone = via === 'whatsapp' || via === 'both';
    const needEmail = via === 'email' || via === 'both';
    $('#customerPhone').prop('required', needPhone);
    $('#customerEmail').prop('required', needEmail);
    let hint = 'Choose how to send the item list after this invoice is created.';
    if (via === 'whatsapp') hint = 'Enter a customer phone number. WhatsApp will open with the item list.';
    if (via === 'email') hint = 'Enter a customer email. The item list and PDF will be emailed.';
    if (via === 'both') hint = 'Enter both phone and email. WhatsApp will open and the invoice will be emailed.';
    if (via === 'none') hint = 'The invoice will be saved only. You can still send it later from the invoice page.';
    $('#sendViaHint').text(hint);
  }

  $('input[name="send_via"]').on('change', syncSendViaFields);
  $('#customerEmail, #customerPhone').on('input change', inferSendViaFromFields);
  $('#invoiceForm').on('submit', function (e) {
    inferSendViaFromFields();
    const via = selectedSendVia();
    const phone = String($('#customerPhone').val() || '').replace(/\D/g, '');
    const email = String($('#customerEmail').val() || '').trim();
    if ((via === 'whatsapp' || via === 'both') && phone.length < 9) {
      e.preventDefault();
      alert('Enter a customer phone number to send this invoice on WhatsApp.');
      $('#customerPhone').focus();
      return false;
    }
    if ((via === 'email' || via === 'both') && email === '') {
      e.preventDefault();
      alert('Enter a customer email address to send this invoice by email.');
      $('#customerEmail').focus();
      return false;
    }
  });
  syncSendViaFields();

  bindRow($('#linesBody .line-row'));
  initItemSelect($('#linesBody .line-row .item-select'));
  updateRemoveButtons();
  recalcInvoice();
})();
</script>
@endsection
