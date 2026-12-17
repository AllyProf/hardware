@extends('layouts.app')

@section('title', __('branch_transfers.new'))

@section('styles')
<style>
  .move-page .move-flow {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 16px;
    padding: 12px 16px;
    background: #e3f2fd;
    border: 1px solid #bbdefb;
    border-radius: 8px;
    margin-bottom: 1rem;
  }
  .move-page .move-flow .flow-box {
    background: #fff;
    border: 1px solid #90caf9;
    border-radius: 6px;
    padding: 8px 12px;
    font-weight: 700;
    color: #1565C0;
  }
  .move-page .move-flow .flow-arrow { color: #1565C0; font-size: 1.1rem; }
  .move-page .move-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 12px;
  }
  .move-page .items-filter-bars {
    padding: 0 0 12px;
    margin-bottom: 4px;
  }
  .move-page .items-filter-row-label {
    display: block;
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #6c757d;
    margin-bottom: 6px;
  }
  .move-page .category-tabs {
    flex: none;
    width: 100%;
    max-width: 100%;
    flex-wrap: nowrap;
    overflow-x: auto;
    overflow-y: hidden;
    align-items: stretch;
    gap: 8px;
    padding-bottom: 2px;
    scrollbar-width: thin;
    scrollbar-color: #c8cdd3 transparent;
  }
  .move-page .category-tabs::-webkit-scrollbar { height: 5px; }
  .move-page .category-tabs::-webkit-scrollbar-thumb {
    background: #c8cdd3;
    border-radius: 4px;
  }
  .move-page .category-tab {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    box-sizing: border-box;
    white-space: nowrap;
  }
  .move-page .qty-input { max-width: 100px; }
  .move-page .unit-select { min-width: 110px; }
  .move-page tr.is-hidden { display: none; }
  .move-page tr.is-selected { background: #eef5fc; }
  .move-page tr.status-empty { opacity: 0.55; }
  .move-page .select-col { width: 42px; text-align: center; }
  .move-page .selection-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 12px 14px;
    margin-top: 12px;
    position: sticky;
    bottom: 8px;
    z-index: 5;
  }
  .move-page .pager-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 12px;
  }
  .move-page .pager-bar .pagination { margin: 0; }
  .move-page .pager-bar .page-link { cursor: pointer; color: #1565C0; }
  .move-page .pager-bar .page-item.active .page-link {
    background: #1565C0; border-color: #1565C0; color: #fff;
  }
  .move-page .pager-bar .page-item.disabled .page-link { cursor: default; }
  .move-page .btn-move {
    background: #1565C0;
    border-color: #1565C0;
  }
  .move-page .btn-move:hover { background: #0d47a1; border-color: #0d47a1; }
</style>
@endsection

@section('content')
@php
  $singleDestination = ($destinations ?? collect())->count() === 1;
  $availableCount = collect($catalog)->where('from_stock', '>', 0)->count();
@endphp
<div class="move-page">
<div class="app-title">
  <div>
    <h1><i class="fa fa-exchange"></i> {{ __('branch_transfers.new') }}</h1>
    <p>Pick items from Store Stock and set the quantity to move.</p>
  </div>
  <a href="{{ route('branch-transfers.index') }}" class="btn btn-secondary"><i class="fa fa-arrow-left"></i> {{ __('branch_transfers.back') }}</a>
</div>

@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="move-flow">
  <div>
    <small class="text-muted d-block">From</small>
    <span class="flow-box"><i class="fa fa-archive"></i> {{ $mainBranch->name }}</span>
  </div>
  <span class="flow-arrow"><i class="fa fa-long-arrow-right"></i></span>
  <div>
    <small class="text-muted d-block">To</small>
    @if($singleDestination)
      <span class="flow-box"><i class="fa fa-shopping-basket"></i> {{ $toBranch->name }}</span>
    @else
      <form method="GET" action="{{ route('branch-transfers.create') }}" class="mb-0">
        <select name="to_branch_id" class="form-control form-control-sm" style="min-width:180px;" onchange="this.form.submit()">
          @foreach($destinations as $branch)
            <option value="{{ $branch->id }}" @selected((int) $toBranch->id === (int) $branch->id)>{{ $branch->name }}</option>
          @endforeach
        </select>
      </form>
    @endif
  </div>
  <div class="ml-auto text-muted small">
    {{ $availableCount }} item(s) available to move
  </div>
</div>

<form method="POST" action="{{ route('branch-transfers.store') }}" id="supplyForm">
  @csrf
  <input type="hidden" name="to_branch_id" value="{{ $toBranch->id }}">
  <input type="hidden" name="transfer_date" value="{{ old('transfer_date', date('Y-m-d')) }}">

  <div class="tile">
    <div class="tile-body">
      <div class="move-toolbar">
        <input type="search" id="supplySearch" class="form-control" placeholder="{{ __('branch_transfers.search') }}" style="max-width: 280px;">
        <div class="custom-control custom-switch">
          <input type="checkbox" class="custom-control-input" id="showAvailableOnly" checked>
          <label class="custom-control-label" for="showAvailableOnly">In stock only</label>
        </div>
      </div>

      @php
        $categoryFilters = collect($catalog)
            ->map(fn ($row) => [
                'name' => $row['category'] ?: __('branch_transfers.uncategorized'),
                'slug' => $row['category_slug'] ?? 'uncategorized',
            ])
            ->unique('slug')
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
      @endphp
      @if($categoryFilters->isNotEmpty())
      <div class="items-filter-bars">
        <div class="items-filter-row">
          <span class="items-filter-row-label">Category</span>
          <div class="category-tabs" id="categoryTabs">
            <button type="button" class="category-tab active" data-category="all">All Categories</button>
            @foreach($categoryFilters as $cat)
              <button type="button" class="category-tab" data-category="{{ $cat['slug'] }}">{{ $cat['name'] }}</button>
            @endforeach
          </div>
        </div>
      </div>
      @endif

      <div class="table-responsive">
        <table class="table table-hover table-bordered mb-0" id="supplyTable">
          <thead class="thead-light">
            <tr>
              <th class="select-col">
                <input type="checkbox" id="selectAllVisible" title="{{ __('branch_transfers.select_all') }}">
              </th>
              <th>{{ __('branch_transfers.item') }}</th>
              <th style="width: 140px;">Available</th>
              <th style="width: 140px;">{{ __('branch_transfers.unit') }}</th>
              <th style="width: 130px;">{{ __('branch_transfers.qty') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach($catalog as $i => $row)
              @php
                $oldQty = old('items.'.$i.'.qty');
                $oldPackagingId = old('items.'.$i.'.item_packaging_id', $row['default_packaging_id'] ?? 0);
                $preselected = $oldQty !== null && (float) $oldQty > 0;
                $packagings = $row['packagings'] ?? [];
              @endphp
              <tr class="supply-row {{ $row['from_stock'] > 0 ? '' : 'status-empty' }} {{ $preselected ? 'is-selected' : '' }}"
                  data-name="{{ strtolower($row['name'].' '.($row['brand'] ?? '').' '.($row['sku'] ?? '')) }}"
                  data-category="{{ $row['category_slug'] ?? 'uncategorized' }}"
                  data-available="{{ $row['from_stock'] > 0 ? '1' : '0' }}"
                  data-can="{{ $row['can_transfer'] ? '1' : '0' }}"
                  data-stock="{{ $row['from_stock'] }}">
                <td class="select-col">
                  <input type="checkbox" class="item-select" {{ $row['can_transfer'] ? '' : 'disabled' }} {{ $preselected ? 'checked' : '' }}>
                  <input type="hidden" name="items[{{ $i }}][from_item_id]" value="{{ $row['from_item_id'] }}">
                </td>
                <td>
                  <strong>{{ $row['name'] }}</strong>
                  @if($row['brand'] || $row['category'])
                    <br><small class="text-muted">{{ collect([$row['brand'] ?? null, $row['category'] ?? null])->filter()->implode(' · ') }}</small>
                  @endif
                </td>
                <td><strong>{{ $row['from_stock_display'] }}</strong></td>
                <td>
                  @if($row['can_transfer'] && count($packagings))
                    <select class="form-control form-control-sm unit-select" name="items[{{ $i }}][item_packaging_id]" {{ $preselected ? '' : 'disabled' }}>
                      @foreach($packagings as $pkg)
                        <option value="{{ $pkg['id'] }}"
                                data-qpu="{{ $pkg['quantity_per_unit'] }}"
                                data-max="{{ $pkg['max_qty'] }}"
                                data-name="{{ $pkg['name'] }}"
                                @selected((string) $oldPackagingId === (string) $pkg['id'])>
                          {{ $pkg['name'] }}@if($pkg['quantity_per_unit'] > 1) ({{ $pkg['quantity_per_unit'] }} pcs)@endif
                        </option>
                      @endforeach
                    </select>
                  @else
                    <input type="hidden" name="items[{{ $i }}][item_packaging_id]" value="{{ $row['default_packaging_id'] ?? 0 }}">
                    <span class="text-muted">{{ __('branch_transfers.pcs') }}</span>
                  @endif
                </td>
                <td>
                  @if($row['can_transfer'])
                    <input type="number" class="form-control form-control-sm qty-input" name="items[{{ $i }}][qty]"
                           min="0" step="1"
                           value="{{ $preselected ? $oldQty : '' }}"
                           placeholder="0" {{ $preselected ? '' : 'disabled' }}>
                    <small class="text-muted qty-hint">{{ __('branch_transfers.max') }} {{ $row['max_qty'] }}</small>
                  @else
                    <input type="hidden" name="items[{{ $i }}][qty]" value="0">
                    <span class="text-muted">—</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @if(count($catalog) === 0)
        <p class="text-muted text-center py-4 mb-0">{{ __('branch_transfers.empty_main') }}</p>
      @endif
      <p id="noVisibleRows" class="text-muted text-center py-3 d-none">{{ __('branch_transfers.empty_filter') }}</p>
      <div class="pager-bar" id="supplyPager"></div>

      <div class="selection-bar">
        <span id="selectionSummary">{{ __('branch_transfers.none_selected') }}</span>
        <div>
          <a href="{{ route('branch-transfers.index') }}" class="btn btn-secondary">{{ __('branch_transfers.back') }}</a>
          <button type="submit" class="btn btn-primary btn-move" id="supplySubmit" {{ count($catalog) ? '' : 'disabled' }}>
            <i class="fa fa-exchange"></i> {{ __('branch_transfers.submit') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</form>
</div>
@endsection

@section('scripts')
<script>
(function () {
  const searchInput = document.getElementById('supplySearch');
  const availableOnly = document.getElementById('showAvailableOnly');
  const rows = Array.from(document.querySelectorAll('.supply-row'));
  const emptyEl = document.getElementById('noVisibleRows');
  const selectAll = document.getElementById('selectAllVisible');
  const summaryEl = document.getElementById('selectionSummary');
  const form = document.getElementById('supplyForm');
  const pagerEl = document.getElementById('supplyPager');
  const PAGE_SIZE = 15;
  let currentPage = 1;
  let category = 'all';
  const showingTpl = @json(__('branch_transfers.page_showing'));
  const prevLabel = @json(__('branch_transfers.prev'));
  const nextLabel = @json(__('branch_transfers.next'));

  function selectedPackaging(row) {
    const select = row.querySelector('.unit-select');
    if (!select) {
      return { qpu: 1, max: parseFloat(row.dataset.stock || '0') || 0, name: 'pcs' };
    }
    const option = select.options[select.selectedIndex];
    return {
      qpu: Math.max(1, parseInt(option && option.dataset.qpu ? option.dataset.qpu : '1', 10) || 1),
      max: parseInt(option && option.dataset.max ? option.dataset.max : '0', 10) || 0,
      name: (option && option.dataset.name) || 'pcs'
    };
  }

  function updateQtyHint(row) {
    const hint = row.querySelector('.qty-hint');
    const qty = row.querySelector('.qty-input');
    const pkg = selectedPackaging(row);
    if (qty) qty.max = pkg.max;
    if (hint) {
      hint.textContent = @json(__('branch_transfers.max')) + ' ' + pkg.max + ' ' + pkg.name
        + (pkg.qpu > 1 ? ' (' + pkg.qpu + ' pcs)' : '');
    }
  }

  function setRowSelected(row, selected) {
    const checkbox = row.querySelector('.item-select');
    const qty = row.querySelector('.qty-input');
    const unit = row.querySelector('.unit-select');
    if (!checkbox || checkbox.disabled) return;
    checkbox.checked = selected;
    row.classList.toggle('is-selected', selected);
    if (qty) {
      qty.disabled = !selected;
      if (!selected) qty.value = '';
      if (selected && !qty.value) qty.focus();
    }
    if (unit) unit.disabled = !selected;
    updateQtyHint(row);
  }

  function matchingRows() {
    const term = (searchInput.value || '').trim().toLowerCase();
    const onlyAvailable = !availableOnly || availableOnly.checked;
    return rows.filter(function (row) {
      const available = row.dataset.available === '1';
      const matchesFilter = !onlyAvailable || available;
      const matchesCategory = category === 'all' || (row.dataset.category || 'uncategorized') === category;
      const matchesSearch = term === '' || (row.dataset.name || '').indexOf(term) !== -1;
      return matchesFilter && matchesCategory && matchesSearch;
    });
  }

  function renderPager(total, totalPages) {
    if (!pagerEl) return;
    if (total === 0) {
      pagerEl.innerHTML = '';
      return;
    }
    const from = ((currentPage - 1) * PAGE_SIZE) + 1;
    const to = Math.min(currentPage * PAGE_SIZE, total);
    const info = showingTpl
      .replace(':from', String(from))
      .replace(':to', String(to))
      .replace(':total', String(total));

    let buttons = '';
    buttons += '<li class="page-item' + (currentPage <= 1 ? ' disabled' : '') + '">'
      + '<a class="page-link" href="#" data-page="' + (currentPage - 1) + '">' + prevLabel + '</a></li>';

    const windowSize = 5;
    let start = Math.max(1, currentPage - Math.floor(windowSize / 2));
    let end = Math.min(totalPages, start + windowSize - 1);
    start = Math.max(1, end - windowSize + 1);

    for (let p = start; p <= end; p++) {
      buttons += '<li class="page-item' + (p === currentPage ? ' active' : '') + '">'
        + '<a class="page-link" href="#" data-page="' + p + '">' + p + '</a></li>';
    }

    buttons += '<li class="page-item' + (currentPage >= totalPages ? ' disabled' : '') + '">'
      + '<a class="page-link" href="#" data-page="' + (currentPage + 1) + '">' + nextLabel + '</a></li>';

    pagerEl.innerHTML = '<span class="text-muted small">' + info + '</span>'
      + '<nav><ul class="pagination pagination-sm">' + buttons + '</ul></nav>';
  }

  function apply(resetPage) {
    if (resetPage) currentPage = 1;
    const matched = matchingRows();
    const totalPages = Math.max(1, Math.ceil(matched.length / PAGE_SIZE));
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;
    const start = (currentPage - 1) * PAGE_SIZE;
    const pageRows = matched.slice(start, start + PAGE_SIZE);
    const pageSet = new Set(pageRows);

    rows.forEach(function (row) {
      row.classList.toggle('is-hidden', !pageSet.has(row));
    });
    if (emptyEl) emptyEl.classList.toggle('d-none', matched.length > 0 || rows.length === 0);
    renderPager(matched.length, totalPages);
    syncSelectAll();
  }

  function visibleRows() {
    return rows.filter(function (row) { return !row.classList.contains('is-hidden'); });
  }

  function syncSelectAll() {
    if (!selectAll) return;
    const selectable = visibleRows().filter(function (row) {
      const box = row.querySelector('.item-select');
      return box && !box.disabled;
    });
    const checked = selectable.filter(function (row) { return row.querySelector('.item-select').checked; });
    selectAll.checked = selectable.length > 0 && checked.length === selectable.length;
    selectAll.indeterminate = checked.length > 0 && checked.length < selectable.length;
  }

  function updateSummary() {
    let items = 0;
    let pieces = 0;
    rows.forEach(function (row) {
      const box = row.querySelector('.item-select');
      const qty = row.querySelector('.qty-input');
      if (box && box.checked) {
        items++;
        const pkg = selectedPackaging(row);
        pieces += (parseFloat(qty && qty.value ? qty.value : 0) || 0) * pkg.qpu;
      }
    });
    if (!summaryEl) return;
    if (items === 0) {
      summaryEl.textContent = @json(__('branch_transfers.none_selected'));
    } else {
      summaryEl.textContent = items + ' ' + @json(__('branch_transfers.selected_items')) + ' · ' + pieces + ' ' + @json(__('branch_transfers.pieces'));
    }
  }

  rows.forEach(function (row) {
    const checkbox = row.querySelector('.item-select');
    const qty = row.querySelector('.qty-input');
    const unit = row.querySelector('.unit-select');
    if (checkbox) {
      checkbox.addEventListener('change', function () {
        setRowSelected(row, checkbox.checked);
        syncSelectAll();
        updateSummary();
      });
    }
    if (qty) {
      qty.addEventListener('input', function () {
        const hasQty = parseFloat(qty.value || '0') > 0;
        if (hasQty && checkbox && !checkbox.checked) {
          setRowSelected(row, true);
        }
        updateSummary();
        syncSelectAll();
      });
    }
    if (unit) {
      unit.addEventListener('change', function () {
        updateQtyHint(row);
        updateSummary();
      });
    }
    updateQtyHint(row);
  });

  if (selectAll) {
    selectAll.addEventListener('change', function () {
      visibleRows().forEach(function (row) {
        setRowSelected(row, selectAll.checked);
      });
      updateSummary();
      syncSelectAll();
    });
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.confirmed === '1') return;
      e.preventDefault();

      rows.forEach(function (row) {
        const qty = row.querySelector('.qty-input');
        const unit = row.querySelector('.unit-select');
        if (qty && qty.disabled) qty.disabled = false;
        if (unit && unit.disabled) unit.disabled = false;
        if (qty && !qty.value) qty.value = '0';
      });

      let items = 0;
      let pieces = 0;
      rows.forEach(function (row) {
        const box = row.querySelector('.item-select');
        const qty = row.querySelector('.qty-input');
        if (box && box.checked && qty && parseFloat(qty.value || '0') > 0) {
          items++;
          const pkg = selectedPackaging(row);
          pieces += (parseFloat(qty.value) || 0) * pkg.qpu;
        }
      });

      if (items === 0) {
        rows.forEach(function (row) {
          const box = row.querySelector('.item-select');
          const qty = row.querySelector('.qty-input');
          const unit = row.querySelector('.unit-select');
          if (qty && (!box || !box.checked)) qty.disabled = true;
          if (unit && (!box || !box.checked)) unit.disabled = true;
        });
        alert(@json(__('branch_transfers.no_qty')));
        return;
      }

      const text = @json(__('branch_transfers.send_confirm_text'))
        .replace(':items', String(items))
        .replace(':pieces', String(pieces))
        .replace(':branch', @json($toBranch->name));

      Swal.fire({
        title: @json(__('branch_transfers.send_confirm_title')),
        text: text,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1565C0',
        cancelButtonColor: '#6c757d',
        confirmButtonText: @json(__('branch_transfers.send_confirm_yes')),
        cancelButtonText: @json(__('branch_transfers.send_confirm_no'))
      }).then(function (result) {
        if (!result.isConfirmed) {
          rows.forEach(function (row) {
            const box = row.querySelector('.item-select');
            const qty = row.querySelector('.qty-input');
            const unit = row.querySelector('.unit-select');
            if (qty && (!box || !box.checked)) qty.disabled = true;
            if (unit && (!box || !box.checked)) unit.disabled = true;
          });
          return;
        }
        form.dataset.confirmed = '1';
        const button = document.getElementById('supplySubmit');
        if (typeof setSubmitButtonLoading === 'function') {
          setSubmitButtonLoading(form, button);
        }
        if (typeof window.appShowPageLoader === 'function') {
          window.appShowPageLoader();
        }
        form.submit();
      });
    });
  }

  if (pagerEl) {
    pagerEl.addEventListener('click', function (e) {
      const link = e.target.closest('a[data-page]');
      if (!link || link.parentElement.classList.contains('disabled')) return;
      e.preventDefault();
      const page = parseInt(link.getAttribute('data-page'), 10);
      if (!page || page === currentPage) return;
      currentPage = page;
      apply();
    });
  }

  document.querySelectorAll('#categoryTabs .category-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
      document.querySelectorAll('#categoryTabs .category-tab').forEach(function (t) { t.classList.remove('active'); });
      tab.classList.add('active');
      category = tab.dataset.category || 'all';
      apply(true);
    });
  });

  searchInput.addEventListener('input', function () { apply(true); });
  if (availableOnly) {
    availableOnly.addEventListener('change', function () { apply(true); });
  }
  apply();
  updateSummary();
})();
</script>
@endsection
