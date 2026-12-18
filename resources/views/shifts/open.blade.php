@extends('layouts.app')

@section('title', 'Open Shift — Stock Check')

@section('styles')
<style>
  .stock-check-table input[type="number"] { max-width: 110px; }
  .variance-ok { color: #28a745; font-weight: bold; }
  .variance-bad { color: #dc3545; font-weight: bold; }
  .variance-short { color: #dc3545; font-weight: bold; }
  .sticky-actions {
    position: sticky;
    bottom: 0;
    background: #fff;
    border-top: 1px solid #dee2e6;
    padding: 15px;
    z-index: 5;
  }
  .stock-search-wrap { max-width: 320px; }
  .reason-required-label { display: none; color: #dc3545; font-size: 0.75rem; }
  .stock-row.needs-reason .reason-required-label { display: block; }
  .stock-row.needs-reason .item-note { border-color: #dc3545; }
  .count-pcs-wrap { display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px; }
  .count-pcs-label { font-size: 0.75rem; color: #6c757d; font-weight: 600; white-space: nowrap; }
  .bulk-count-hint { display: block; font-size: 0.72rem; color: #6c757d; margin-top: 4px; }
  .shift-item-cat {
    display: none;
    margin-top: 6px;
    padding: 2px 8px;
    border-radius: 999px;
    background: #f1f3f5;
    color: #495057;
    font-size: 0.72rem;
    font-weight: 600;
  }

  @media (max-width: 991.98px) {
    .shift-open-page {
      overflow-x: hidden;
      max-width: 100%;
      width: 100%;
      padding-bottom: 88px;
    }
    .shift-open-page .app-title { display: none !important; }
    .shift-open-page .tile {
      border-radius: 12px;
      padding: 12px;
      overflow-x: hidden;
      max-width: 100%;
    }
    .shift-open-page .d-flex {
      min-width: 0;
      margin-left: 0 !important;
      margin-right: 0 !important;
    }
    .shift-open-page .stock-search-wrap {
      max-width: 100%;
      width: 100%;
      min-width: 0;
    }
    .shift-open-page .stock-search-wrap .form-control {
      min-height: 42px;
      border-radius: 10px;
      width: 100%;
    }
    .shift-open-page .category-tabs {
      display: flex;
      flex-wrap: nowrap;
      overflow-x: auto;
      overflow-y: hidden;
      -webkit-overflow-scrolling: touch;
      gap: 8px;
      padding-bottom: 4px;
      width: 100%;
      max-width: 100%;
      min-width: 0;
    }
    .shift-open-page .category-tab {
      flex: 0 0 auto;
      white-space: nowrap;
    }
    .shift-open-page .table-responsive {
      max-height: none !important;
      overflow: hidden !important;
      max-width: 100%;
    }
    .shift-open-page .stock-check-table {
      display: block;
      width: 100%;
      max-width: 100%;
      border: 0;
      table-layout: fixed;
    }
    .shift-open-page .stock-check-table thead { display: none; }
    .shift-open-page .stock-check-table tbody { display: block; width: 100%; }
    .shift-open-page .stock-row {
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
      gap: 8px 10px;
      align-items: stretch;
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
      border: 1px solid #e9ecef;
      border-radius: 12px;
      padding: 12px;
      margin-bottom: 10px;
      background: #fff;
      box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .shift-open-page .stock-row td {
      display: block;
      width: auto !important;
      max-width: 100%;
      min-width: 0;
      border: 0 !important;
      padding: 0 !important;
      text-align: left !important;
      overflow-wrap: anywhere;
      word-break: break-word;
    }
    .shift-open-page .shift-item-cat {
      display: block;
      width: fit-content;
      margin-top: 8px;
    }
    .shift-open-page .stock-row td:nth-child(1) {
      grid-column: 1 / -1;
      order: 1;
      padding-bottom: 4px !important;
    }
    .shift-open-page .stock-row td:nth-child(2) { display: none !important; }
    .shift-open-page .stock-row td:nth-child(3),
    .shift-open-page .stock-row td:nth-child(5) {
      background: #f8f9fa;
      border-radius: 10px;
      padding: 10px !important;
    }
    .shift-open-page .stock-row td:nth-child(3) { order: 2; }
    .shift-open-page .stock-row td:nth-child(5) { order: 3; }
    .shift-open-page .stock-row td:nth-child(4) {
      grid-column: 1 / -1;
      order: 4;
      padding-top: 4px !important;
    }
    .shift-open-page .stock-row td:nth-child(6) {
      grid-column: 1 / -1;
      order: 5;
    }
    .shift-open-page .stock-row td:nth-child(3)::before,
    .shift-open-page .stock-row td:nth-child(4)::before,
    .shift-open-page .stock-row td:nth-child(5)::before,
    .shift-open-page .stock-row td:nth-child(6)::before {
      display: block;
      font-size: 0.68rem;
      text-transform: uppercase;
      color: #6c757d;
      font-weight: 700;
      letter-spacing: 0.02em;
      margin-bottom: 4px;
    }
    .shift-open-page .stock-row td:nth-child(3)::before { content: "System stock"; }
    .shift-open-page .stock-row td:nth-child(4)::before { content: "Physical count"; }
    .shift-open-page .stock-row td:nth-child(5)::before { content: "Variance"; }
    .shift-open-page .stock-row td:nth-child(6)::before { content: "Reason"; }
    .shift-open-page .stock-row .variance-cell {
      font-size: 1.15rem;
      line-height: 1.3;
    }
    .shift-open-page .count-pcs-wrap {
      display: flex;
      justify-content: flex-start;
      align-items: center;
      width: 100%;
      max-width: 100%;
    }
    .shift-open-page .count-pcs-wrap .form-control {
      flex: 1 1 auto;
      width: auto;
      max-width: none;
      min-width: 0;
      min-height: 42px;
      text-align: center;
      font-weight: 700;
    }
    .shift-open-page .count-pcs-label { flex: 0 0 auto; }
    .shift-open-page .item-note { min-height: 42px; width: 100%; }
    .shift-open-page .sticky-actions {
      position: fixed;
      left: 0;
      right: 0;
      bottom: calc(76px + env(safe-area-inset-bottom, 0px));
      z-index: 1035;
      text-align: center !important;
      margin: 0;
      padding: 8px 16px 0;
      background: transparent;
      box-shadow: none;
    }
    .shift-open-page .sticky-actions .btn {
      width: 100%;
      min-height: 48px;
      border-radius: 12px;
      font-weight: 700;
      box-shadow: 0 6px 16px rgba(40, 167, 69, 0.3);
    }
  }
</style>
@endsection

@section('content')
<div class="shift-open-page">
<div class="app-title" data-tour="shift-stock-check">
  <div>
    <h1><i class="fa fa-clipboard"></i> Open Shift — Physical Stock Check</h1>
    <p>Verify stock on hand before selling. Enter physical count in <strong>pieces (pcs)</strong> only — change only where different from system stock.</p>
  </div>
  <a href="{{ route('shifts.index') }}" class="btn btn-secondary"><i class="fa fa-arrow-left"></i> Back</a>
</div>

@include('home.partials.my-stock-shortages')

<div class="tile">
  <form action="{{ route('shifts.store') }}" method="POST" id="openShiftForm">
    @csrf
    <input type="hidden" name="counts_json" id="shiftCountsJson" value="{{ old('counts_json') }}">
    <input type="hidden" name="notes_json" id="shiftNotesJson" value="{{ old('notes_json') }}">

    @if($items->isEmpty())
      <div class="alert alert-warning mb-0">
        <i class="fa fa-exclamation-triangle"></i> No items with stock on hand. Receive stock or add items before opening a shift.
      </div>
    @else
      <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 12px;">
        <div class="category-tabs" id="shiftCategoryTabs">
          <button type="button" class="category-tab active" data-category="all">
            <i class="fa fa-th-large"></i> {{ __('stock.filters.all_items') }}
            <span class="badge badge-light ml-1">{{ $items->count() }}</span>
          </button>
          @foreach($shiftCategories ?? [] as $category)
          <button type="button" class="category-tab" data-category="{{ $category['slug'] }}">
            {{ $category['name'] }}
            <span class="badge badge-light ml-1">{{ $category['count'] }}</span>
          </button>
          @endforeach
        </div>
        <div class="stock-search-wrap">
          <input type="text" id="itemSearch" class="form-control form-control-sm" placeholder="Search by name or SKU...">
        </div>
      </div>

      <div class="table-responsive" style="max-height: 55vh; overflow-y: auto;">
        <table class="table table-bordered table-sm stock-check-table" id="stockCheckTable">
          <thead style="position: sticky; top: 0; background: #fff; z-index: 2;">
            <tr>
              <th>{{ __('tables.columns.item') }}</th>
              <th>{{ __('tables.columns.category') }}</th>
              <th class="text-right">System Stock</th>
              <th class="text-right">Physical Count <small class="text-muted">(pcs only)</small></th>
              <th class="text-right">Variance</th>
              <th>{{ __('tables.columns.reason_notes') }}</th>
            </tr>
          </thead>
          <tbody>
            @php
              $postedCounts = json_decode((string) old('counts_json', ''), true);
              if (! is_array($postedCounts) || $postedCounts === []) {
                $postedCounts = old('counts', []);
              }
            @endphp
            @foreach($items as $item)
              @php
                $stockInfo = $item->stock_info ?? app(\App\Services\ItemStockDisplayService::class)->format($item);
                $system = (float) $stockInfo['pieces'];
                $counted = $postedCounts[$item->id] ?? $postedCounts[(string) $item->id] ?? old('counts.'.$item->id, $system);
                $variance = (float) $counted - $system;
                $hasBulk = $stockInfo['has_bulk_stock'] ?? false;
              @endphp
              <tr class="stock-row"
                  data-item-id="{{ $item->id }}"
                  data-search="{{ strtolower($item->name.' '.($item->sku ?? '').' '.($item->category->name ?? '')) }}"
                  data-category="{{ \Illuminate\Support\Str::slug($item->category->name ?? 'uncategorized') ?: 'uncategorized' }}"
                  data-system="{{ $system }}"
                  @if($hasBulk) data-pack-size="{{ $stockInfo['pack_size'] }}" data-bulk-name="{{ $stockInfo['bulk_name'] }}" @endif>
                <td>
                  <strong>{{ $item->name }}</strong>
                  @if($item->sku)<br><small class="text-muted">{{ $item->sku }}</small>@endif
                  <span class="shift-item-cat">{{ $item->category->name ?? '—' }}</span>
                </td>
                <td>{{ $item->category->name ?? '—' }}</td>
                <td class="text-right system-stock">
                  {{ $stockInfo['units_display'] ?? $stockInfo['stock_display'] }}
                  @if(!empty($stockInfo['has_bulk_stock']))
                    <br><small class="text-muted">{{ $stockInfo['formatted_pieces'] }} pcs total</small>
                  @endif
                </td>
                <td class="text-right">
                  <div class="count-pcs-wrap ml-auto">
                    <input type="number"
                           name="counts[{{ $item->id }}]"
                           class="form-control form-control-sm counted-stock"
                           min="0"
                           step="{{ $hasBulk ? '1' : '0.01' }}"
                           value="{{ fmod((float) $counted, 1.0) === 0.0 ? (int) $counted : $counted }}">
                    <span class="count-pcs-label">pcs</span>
                  </div>
                  @if($hasBulk)
                    <small class="bulk-count-hint"></small>
                  @endif
                </td>
                <td class="text-right variance-cell {{ abs($variance) < 0.001 ? 'variance-ok' : ($variance < 0 ? 'variance-short' : 'variance-bad') }}">{{ number_format($variance, 2) }}</td>
                <td>
                  <input type="text" name="notes[{{ $item->id }}]" class="form-control form-control-sm item-note" value="{{ old('notes.'.$item->id) }}" placeholder="Optional unless count is lower">
                  <small class="reason-required-label">Reason required — physical count is below system stock</small>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="form-group mt-4 mb-0">
        <label class="control-label">Opening Notes (optional)</label>
        <textarea name="opening_notes" class="form-control" rows="2" placeholder="Any general remarks before starting shift...">{{ old('opening_notes') }}</textarea>
      </div>

      <div class="sticky-actions text-right mt-3">
        <button type="submit" class="btn btn-success btn-lg">
          <i class="fa fa-check"></i> Confirm Stock &amp; Open Shift
        </button>
      </div>
    @endif
  </form>
</div>
</div>
@endsection

@section('scripts')
@if(!$items->isEmpty())
<script>
jQuery(function($) {
  function formatBulkHint(pieces, packSize, bulkName) {
    packSize = Math.max(1, parseInt(packSize, 10) || 1);
    bulkName = bulkName || 'Box';
    pieces = Math.max(0, parseFloat(pieces) || 0);
    const fullBoxes = Math.floor(pieces / packSize);
    const loose = Math.round((pieces - (fullBoxes * packSize)) * 100) / 100;

    if (fullBoxes > 0 && loose > 0.0001) {
      return '= ' + fullBoxes + ' ' + bulkName + ' + ' + (loose % 1 === 0 ? loose : loose.toFixed(2)) + ' pcs';
    }
    if (fullBoxes > 0) {
      return '= ' + fullBoxes + ' ' + bulkName;
    }
    return '= ' + (pieces % 1 === 0 ? pieces : pieces.toFixed(2)) + ' pcs';
  }

  function needsReason($row) {
    const system = parseFloat($row.data('system')) || 0;
    const counted = parseFloat($row.find('.counted-stock').val()) || 0;
    return counted < system - 0.0001;
  }

  function updateBulkHint($row) {
    const packSize = $row.data('pack-size');
    if (!packSize) {
      return;
    }

    const counted = parseFloat($row.find('.counted-stock').val()) || 0;
    $row.find('.bulk-count-hint').text(formatBulkHint(counted, packSize, $row.data('bulk-name')));
  }

  function updateVariance($row) {
    const system = parseFloat($row.data('system')) || 0;
    const counted = parseFloat($row.find('.counted-stock').val()) || 0;
    const variance = counted - system;
    const $cell = $row.find('.variance-cell');

    $cell.text(variance.toFixed(2));
    $cell.removeClass('variance-ok variance-bad variance-short');

    if (Math.abs(variance) < 0.001) {
      $cell.addClass('variance-ok');
      $row.removeClass('needs-reason');
    } else if (variance < 0) {
      $cell.addClass('variance-short');
      $row.addClass('needs-reason');
    } else {
      $cell.addClass('variance-bad');
      $row.removeClass('needs-reason');
    }

    updateBulkHint($row);
  }

  let activeCategory = 'all';

  function applyShiftFilters() {
    const q = ($('#itemSearch').val() || '').toLowerCase().trim();
    $('.stock-row').each(function() {
      const text = $(this).data('search') || '';
      const category = String($(this).data('category') || '');
      const matchesSearch = !q || text.indexOf(q) !== -1;
      const matchesCategory = activeCategory === 'all' || category === activeCategory;
      $(this).toggle(matchesSearch && matchesCategory);
    });
  }

  $('#shiftCategoryTabs').on('click', '.category-tab', function() {
    activeCategory = $(this).data('category') || 'all';
    $('#shiftCategoryTabs .category-tab').removeClass('active');
    $(this).addClass('active');
    applyShiftFilters();
  });

  $('#itemSearch').on('input', applyShiftFilters);

  $('.counted-stock, .item-note').on('input', function() {
    updateVariance($(this).closest('tr'));
  });

  $('#openShiftForm').on('submit', function(e) {
    e.preventDefault();

    const $form = $(this);
    const counts = {};
    const notes = {};
    let firstInvalid = null;
    let varianceCount = 0;

    $('.stock-row').each(function() {
      const $row = $(this);
      const id = $row.data('item-id');
      counts[id] = $row.find('.counted-stock').val();
      const note = $.trim($row.find('.item-note').val());
      if (note) {
        notes[id] = note;
      }
      const system = parseFloat($row.data('system')) || 0;
      const counted = parseFloat($row.find('.counted-stock').val()) || 0;
      if (Math.abs(counted - system) > 0.0001) {
        varianceCount++;
      }
      if (needsReason($row) && !note) {
        firstInvalid = $row;
        return false;
      }
    });

    if (firstInvalid) {
      const name = $.trim(firstInvalid.find('td:first strong').text());
      firstInvalid.find('.item-note').focus();
      Swal.fire({
        icon: 'warning',
        title: 'Reason required',
        text: 'Physical count for ' + name + ' is lower than system stock. Please write a reason.',
        confirmButtonColor: '#940000'
      });
      return;
    }

    Swal.fire({
      icon: 'question',
      title: 'Confirm Stock & Open Shift?',
      text: varianceCount
        ? varianceCount + ' item(s) have a different physical count. Open this shift?'
        : 'Physical counts match system stock. Open this shift?',
      showCancelButton: true,
      confirmButtonColor: '#28a745',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Yes, open shift',
      cancelButtonText: 'Cancel'
    }).then(function(result) {
      if (!result.isConfirmed) {
        return;
      }

      $('#shiftCountsJson').val(JSON.stringify(counts));
      $('#shiftNotesJson').val(JSON.stringify(notes));
      $form.find('.counted-stock, .item-note').prop('disabled', true);
      $form.off('submit');
      $form[0].submit();
    });
  });

  $('.stock-row').each(function() {
    updateVariance($(this));
  });
});
</script>
@endif
@endsection
