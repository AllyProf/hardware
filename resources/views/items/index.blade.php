@extends('layouts.app')

@section('title', __('pages.items.title') . ' - SpareParts POS')

@section('styles')
<style>
  .items-page .items-toolbar {
    align-items: center;
    gap: 12px;
    margin-bottom: 0 !important;
  }
  .items-page .items-toolbar .title h3 {
    font-size: 1.25rem;
    font-weight: 600;
    color: #2c3e50;
  }
  .items-page .items-filter-bars {
    padding: 0 1rem 1rem;
    border-bottom: 1px solid #e9ecef;
  }
  .items-page .items-filter-row + .items-filter-row {
    margin-top: 10px;
  }
  .items-page .items-filter-row-label {
    display: block;
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #6c757d;
    margin-bottom: 6px;
  }
  .items-page .business-type-tabs,
  .items-page .category-tabs {
    flex: none;
    width: 100%;
    max-width: 100%;
    flex-wrap: nowrap;
    overflow-x: auto;
    overflow-y: hidden;
    align-items: stretch;
    gap: 8px;
    padding-bottom: 4px;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
    scrollbar-color: #c8cdd3 transparent;
  }
  .items-page .business-type-tab,
  .items-page .category-tab {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    box-sizing: border-box;
  }
  .items-page .item-mobile-card {
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 12px 12px 10px;
    margin-bottom: 10px;
    background: #fff;
  }
  .items-page .item-mobile-name {
    font-weight: 700;
    font-size: 0.95rem;
    line-height: 1.3;
    color: #212529;
    word-break: break-word;
  }
  .items-page .item-mobile-meta {
    margin-top: 3px;
    font-size: 0.78rem;
    color: #6c757d;
    line-height: 1.4;
  }
  .items-page .item-mobile-packs {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-top: 8px;
  }
  .items-page .item-mobile-packs .badge {
    font-size: 10px;
    font-weight: 500;
    margin: 0;
  }
  .items-page .item-mobile-actions {
    display: flex;
    align-items: stretch;
    gap: 8px;
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid #f0f0f0;
  }
  .items-page .item-mobile-actions > a,
  .items-page .item-mobile-actions > form {
    flex: 1 1 0;
  }
  .items-page .item-mobile-actions .btn,
  .items-page .item-mobile-actions form,
  .items-page .item-mobile-actions form .btn {
    width: 100%;
    margin: 0;
    min-height: 36px;
  }
  .items-page .items-mobile-pickers {
    display: none;
  }

  @media (max-width: 991.98px) {
    .items-page {
      overflow-x: hidden;
    }
    .items-page .app-title,
    .items-page .items-toolbar,
    .items-page .items-filter-bars {
      display: none !important;
    }
    .items-page .tile-body {
      padding-top: 0;
    }
    .items-page .items-mobile-pickers {
      display: flex;
      align-items: stretch;
      gap: 8px;
      margin-bottom: 10px;
    }
    .items-page .items-mobile-add {
      flex: 0 0 auto;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      white-space: nowrap;
      border-radius: 10px;
      padding: 10px 14px;
      font-size: 13px;
      font-weight: 700;
    }
    .items-page .items-picker-btn {
      flex: 1 1 auto;
      min-width: 0;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      border: 1px solid #e1e4e8;
      background: #f7f8fa;
      border-radius: 10px;
      padding: 10px 12px;
      font-size: 13px;
      font-weight: 600;
      color: #212529;
    }
    .items-page .items-picker-btn span {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .items-page .items-mobile-search {
      margin-bottom: 12px;
    }
    .items-page .items-mobile-search .form-control {
      border-radius: 10px;
      height: 42px;
    }
    .items-page .tile {
      background: transparent;
      box-shadow: none;
      border: 0;
      padding: 0;
    }
    .items-page .item-mobile-card {
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
  }
</style>
@endsection

@section('content')
<div class="items-page">
<div class="app-title">
  <div>
    <h1><i class="fa fa-th-list"></i> {{ __('pages.items.title') }}</h1>
    <p>{{ __('pages.items.subtitle') }}</p>
  </div>
  <ul class="app-breadcrumb breadcrumb">
    @include('layouts.partials._breadcrumb_manual')
    <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
    <li class="breadcrumb-item"><a href="#">{{ __('menu.items') }}</a></li>
  </ul>
</div>

@if($multiBusiness ?? false)
<div class="alert alert-light border mb-3 py-2 d-none d-lg-block">
  <i class="fa fa-info-circle text-primary"></i>
  <strong>Multi-department shop:</strong> use the tabs below to filter items by business type.
</div>
@endif

<div class="row">
  <div class="col-md-12">
    <div class="tile">
      <div class="tile-title-w-btn items-toolbar">
        <div class="title mb-0">
          <h3 class="mb-0">All Items</h3>
        </div>
        <div class="d-flex align-items-center items-toolbar-side flex-shrink-0">
            @can('add_items')
            <p class="mb-0 items-add-wrap"><a class="btn btn-primary icon-btn" href="{{ route('items.create') }}">
                <i class="fa fa-plus"></i> Add Item
            </a></p>
            @endcan
        </div>
      </div>

      @if(($multiBusiness ?? false) || ($categoryFilters ?? collect())->isNotEmpty() || ($hasUncategorizedItems ?? false))
      <div class="items-mobile-pickers">
        @if($multiBusiness ?? false)
        <button type="button" class="items-picker-btn" id="itemsDeptPickerBtn" data-open-sheet="itemsDeptSheet">
          <span id="itemsDeptPickerLabel">All departments</span>
          <i class="fa fa-chevron-down"></i>
        </button>
        @endif
        @if(($categoryFilters ?? collect())->isNotEmpty() || ($hasUncategorizedItems ?? false))
        <button type="button" class="items-picker-btn" id="itemsCategoryPickerBtn" data-open-sheet="itemsCategorySheet">
          <span id="itemsCategoryPickerLabel">All categories</span>
          <i class="fa fa-chevron-down"></i>
        </button>
        @endif
        @can('add_items')
        <a class="btn btn-primary items-mobile-add" href="{{ route('items.create') }}">
          <i class="fa fa-plus"></i> Add
        </a>
        @endcan
      </div>
      <div class="items-filter-bars">
        @if($multiBusiness ?? false)
        <div class="items-filter-row">
          <span class="items-filter-row-label">Department</span>
          <div class="business-type-tabs" id="businessTypeTabs">
            <button type="button" class="business-type-tab active" data-business-type="all">
              <i class="fa fa-th-large"></i> All
            </button>
            @foreach($businessTypes as $type)
            <button type="button" class="business-type-tab" data-business-type="{{ $type['key'] }}">
              <i class="fa {{ $type['icon'] }}"></i> {{ $type['label'] }}
            </button>
            @endforeach
          </div>
        </div>
        @endif
        @if(($categoryFilters ?? collect())->isNotEmpty() || ($hasUncategorizedItems ?? false))
        <div class="items-filter-row">
          @if($multiBusiness ?? false)
          <span class="items-filter-row-label">Category</span>
          @endif
          <div class="category-tabs" id="categoryTabs">
            <button type="button" class="category-tab active" data-category="all">All Categories</button>
            @foreach($categoryFilters as $cat)
            <button type="button" class="category-tab"
                    data-category="{{ $cat['slug'] }}"
                    data-business-type="{{ $cat['business_type_key'] }}">
              {{ $cat['name'] }}
            </button>
            @endforeach
            @if($hasUncategorizedItems ?? false)
            <button type="button" class="category-tab" data-category="uncategorized" data-business-type="other">
              Uncategorized
            </button>
            @endif
          </div>
        </div>
        @endif
      </div>
      @endif

      <div class="tile-body">
        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="d-lg-none items-mobile-search">
          <input type="search" class="form-control" id="itemsMobileSearch" placeholder="Search items" autocomplete="off" data-typewriter="off">
        </div>

        <div class="d-lg-none" id="itemsMobileList">
          @forelse($items as $item)
            @php
              $businessTypeKey = $item->category?->source_business_type_key ?: 'other';
              $categorySlug = $item->category ? \Illuminate\Support\Str::slug($item->category->name) : 'uncategorized';
            @endphp
            <div class="item-mobile-card"
                 data-business-type="{{ $businessTypeKey }}"
                 data-category="{{ $categorySlug }}"
                 data-search="{{ strtolower($item->name.' '.($item->sku ?? '').' '.($item->brand ?? '').' '.($item->category->name ?? '')) }}">
              <div class="item-mobile-name">{{ $item->name }}</div>
              <div class="item-mobile-meta">
                @if($item->sku){{ $item->sku }} · @endif{{ $item->category->name ?? 'N/A' }}
              </div>
              <div class="item-mobile-packs">
                @foreach($item->packagings->take(3) as $pkg)
                  <span class="badge badge-info">{{ $pkg->packagingType->name }}</span>
                @endforeach
                @if($item->packagings->count() > 3)
                  <span class="badge badge-light border">+{{ $item->packagings->count() - 3 }}</span>
                @endif
              </div>
              <div class="item-mobile-actions">
                <a href="{{ route('items.show', $item->id) }}" class="btn btn-sm btn-primary"><i class="fa fa-eye"></i> View</a>
                @can('edit_items')
                <a href="{{ route('items.edit', $item->id) }}" class="btn btn-sm btn-info"><i class="fa fa-edit"></i> Edit</a>
                @endcan
                @can('delete_items')
                <form action="{{ route('items.destroy', $item->id) }}" method="POST" class="item-delete-form">
                    @csrf
                    @method('DELETE')
                    <button type="button"
                      class="btn btn-sm btn-danger item-delete-btn"
                      title="Delete Item"
                      data-confirm-title="{{ __('pages.items.delete_confirm_title') }}"
                      data-confirm-text="{{ __('pages.items.delete_confirm_text', ['name' => $item->name]) }}">
                      <i class="fa fa-trash"></i>
                    </button>
                </form>
                @endcan
              </div>
            </div>
          @empty
            <p class="text-center text-muted py-4 mb-0">No items registered yet.</p>
          @endforelse
          <p class="text-center text-muted py-3 mb-0 d-none" id="itemsMobileEmpty">No matching items.</p>
        </div>

        <div class="table-responsive items-table-wrap d-none d-lg-block">
        <table class="table table-hover table-bordered" id="sampleTable">
          <thead>
            <tr>
              <th>{{ __('tables.columns.name') }}</th>
              <th>{{ __('tables.columns.sku') }}</th>
              <th>{{ __('tables.columns.category') }}</th>
              <th>{{ __('tables.columns.brand') }}</th>
              <th>{{ __('tables.columns.packaging') }}</th>
              <th>{{ __('tables.columns.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach($items as $item)
                @php
                  $businessTypeKey = $item->category?->source_business_type_key ?: 'other';
                  $categorySlug = $item->category ? \Illuminate\Support\Str::slug($item->category->name) : 'uncategorized';
                @endphp
                <tr data-business-type="{{ $businessTypeKey }}" data-category="{{ $categorySlug }}">
                    <td>
                      <div class="items-name-cell">
                        <strong>{{ $item->name }}</strong>
                      </div>
                    </td>
                    <td>{{ $item->sku }}</td>
                    <td>{{ $item->category->name ?? 'N/A' }}</td>
                    <td>{{ $item->brand }}</td>
                    <td>
                        @foreach($item->packagings as $pkg)
                            <span class="badge badge-info">{{ $pkg->packagingType->name }} ({{ $pkg->quantity_per_unit }} per unit)</span>
                        @endforeach
                    </td>
                    <td class="items-actions">
                        <div class="btn-group">
                            <a href="{{ route('items.show', $item->id) }}" class="btn btn-sm btn-primary" title="View Details"><i class="fa fa-eye"></i><span class="d-none d-md-inline"> View</span></a>
                            @can('edit_items')
                            <a href="{{ route('items.edit', $item->id) }}" class="btn btn-sm btn-info" title="Edit Item"><i class="fa fa-edit"></i></a>
                            @endcan
                            @can('delete_items')
                            <form action="{{ route('items.destroy', $item->id) }}" method="POST" class="item-delete-form" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="button"
                                  class="btn btn-sm btn-danger item-delete-btn"
                                  title="Delete Item"
                                  data-confirm-title="{{ __('pages.items.delete_confirm_title') }}"
                                  data-confirm-text="{{ __('pages.items.delete_confirm_text', ['name' => $item->name]) }}">
                                  <i class="fa fa-trash"></i>
                                </button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
            @if($items->isEmpty())
                <tr class="empty-row">
                    <td colspan="6" class="text-center">No items registered yet.</td>
                </tr>
            @endif
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>
</div>
</div>

@if($multiBusiness ?? false)
<div class="app-bottom-sheet" id="itemsDeptSheet">
  <div class="app-bottom-sheet__backdrop"></div>
  <div class="app-bottom-sheet__panel">
    <div class="app-bottom-sheet__handle"></div>
    <div class="app-bottom-sheet__title">Department</div>
    <button type="button" class="app-bottom-sheet__option is-active" data-business-type="all">
      All departments <i class="fa fa-check"></i>
    </button>
    @foreach($businessTypes as $type)
    <button type="button" class="app-bottom-sheet__option" data-business-type="{{ $type['key'] }}">
      {{ $type['label'] }} <i class="fa fa-check"></i>
    </button>
    @endforeach
  </div>
</div>
@endif

@if(($categoryFilters ?? collect())->isNotEmpty() || ($hasUncategorizedItems ?? false))
<div class="app-bottom-sheet" id="itemsCategorySheet">
  <div class="app-bottom-sheet__backdrop"></div>
  <div class="app-bottom-sheet__panel">
    <div class="app-bottom-sheet__handle"></div>
    <div class="app-bottom-sheet__title">Category</div>
    <button type="button" class="app-bottom-sheet__option is-active" data-category="all">
      All categories <i class="fa fa-check"></i>
    </button>
    @foreach($categoryFilters as $cat)
    <button type="button" class="app-bottom-sheet__option"
            data-category="{{ $cat['slug'] }}"
            data-business-type="{{ $cat['business_type_key'] }}">
      {{ $cat['name'] }} <i class="fa fa-check"></i>
    </button>
    @endforeach
    @if($hasUncategorizedItems ?? false)
    <button type="button" class="app-bottom-sheet__option" data-category="uncategorized" data-business-type="other">
      Uncategorized <i class="fa fa-check"></i>
    </button>
    @endif
  </div>
</div>
@endif
@endsection

@section('scripts')
    <script type="text/javascript" src="{{ asset('panel-assets/js/plugins/jquery.dataTables.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('panel-assets/js/plugins/dataTables.bootstrap.min.js') }}"></script>
    <script type="text/javascript">
    $(function () {
        const hasMultipleBusinessTypes = @json($multiBusiness ?? false);
        const hasCategoryTabs = $('#categoryTabs').length > 0;
        let activeBusinessType = 'all';
        let activeCategory = 'all';
        const isDesktop = window.matchMedia('(min-width: 992px)').matches;
        let table = null;

        if (isDesktop && $('#sampleTable').length) {
            table = $('#sampleTable').DataTable({
                order: [[0, 'asc']],
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            });
        }

        $(document).on('click', '.item-delete-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const btn = this;
            const form = btn.closest('form');
            if (!form) {
                return;
            }
            const title = btn.getAttribute('data-confirm-title') || 'Delete item?';
            const text = btn.getAttribute('data-confirm-text') || '';
            if (typeof window.confirmAction === 'function') {
                window.confirmAction(e, title, text);
                return;
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: title,
                    text: text,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#940000',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, proceed!',
                    cancelButtonText: 'No, cancel!',
                }).then(function (result) {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            }
        });

        function applyMobileFilters() {
            const query = String($('#itemsMobileSearch').val() || '').toLowerCase().trim();
            let visible = 0;

            $('#itemsMobileList .item-mobile-card').each(function () {
                const $card = $(this);
                const typeOk = !hasMultipleBusinessTypes || activeBusinessType === 'all'
                    || String($card.attr('data-business-type')) === String(activeBusinessType);
                const catOk = !hasCategoryTabs || activeCategory === 'all'
                    || String($card.attr('data-category')) === String(activeCategory);
                const searchOk = !query || String($card.attr('data-search') || '').indexOf(query) !== -1;
                const show = typeOk && catOk && searchOk;
                $card.toggle(show);
                if (show) {
                    visible += 1;
                }
            });

            const hasCards = $('#itemsMobileList .item-mobile-card').length > 0;
            $('#itemsMobileEmpty').toggleClass('d-none', !hasCards || visible > 0);
        }

        function refreshCategoryTabVisibility() {
            if (!hasCategoryTabs) {
                return;
            }

            $('#categoryTabs .category-tab').each(function () {
                const $tab = $(this);
                const tabCategory = String($tab.attr('data-category') || 'all');
                const tabBusinessType = String($tab.attr('data-business-type') || '');

                if (tabCategory === 'all') {
                    $tab.show();
                    return;
                }

                if (activeBusinessType === 'all' || !tabBusinessType || tabBusinessType === activeBusinessType) {
                    $tab.show();
                } else {
                    $tab.hide();
                }
            });

            const $active = $('#categoryTabs .category-tab.active:visible');
            if (!$active.length) {
                $('#categoryTabs .category-tab[data-category="all"]').addClass('active');
                activeCategory = 'all';
            }
        }

        function refreshList() {
            applyMobileFilters();
            if (table) {
                table.draw();
            }
        }

        if (table && (hasMultipleBusinessTypes || hasCategoryTabs)) {
            $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
                if (settings.nTable.id !== 'sampleTable') {
                    return true;
                }

                const row = table.row(dataIndex).node();
                const $row = $(row);

                if (hasMultipleBusinessTypes && activeBusinessType !== 'all') {
                    if (String($row.attr('data-business-type')) !== String(activeBusinessType)) {
                        return false;
                    }
                }

                if (hasCategoryTabs && activeCategory !== 'all') {
                    if (String($row.attr('data-category')) !== String(activeCategory)) {
                        return false;
                    }
                }

                return true;
            });
        }

        if (hasMultipleBusinessTypes) {
            $('#businessTypeTabs .business-type-tab').on('click', function () {
                $('#businessTypeTabs .business-type-tab').removeClass('active');
                $(this).addClass('active');
                activeBusinessType = String($(this).attr('data-business-type') || 'all');
                refreshCategoryTabVisibility();
                refreshList();
            });
        }

        if (hasCategoryTabs) {
            refreshCategoryTabVisibility();

            $('#categoryTabs .category-tab').on('click', function () {
                if (!$(this).is(':visible')) {
                    return;
                }

                $('#categoryTabs .category-tab').removeClass('active');
                $(this).addClass('active');
                activeCategory = String($(this).attr('data-category') || 'all');
                refreshList();
            });
        }

        $('#itemsMobileSearch').on('input', applyMobileFilters);
        applyMobileFilters();

        function syncSheetOptions() {
            $('#itemsCategorySheet .app-bottom-sheet__option').each(function () {
                const $opt = $(this);
                const tabCategory = String($opt.attr('data-category') || 'all');
                const tabBusinessType = String($opt.attr('data-business-type') || '');
                const visible = tabCategory === 'all' || activeBusinessType === 'all' || !tabBusinessType || tabBusinessType === activeBusinessType;
                $opt.toggle(visible);
                $opt.toggleClass('is-active', tabCategory === activeCategory);
            });
            $('#itemsDeptSheet .app-bottom-sheet__option').each(function () {
                $(this).toggleClass('is-active', String($(this).attr('data-business-type') || 'all') === activeBusinessType);
            });
        }

        $(document).on('click', '#itemsDeptSheet .app-bottom-sheet__option', function () {
            activeBusinessType = String($(this).attr('data-business-type') || 'all');
            $('#itemsDeptPickerLabel').text($(this).text().replace(/\s+$/, '').trim());
            $('#businessTypeTabs .business-type-tab').removeClass('active');
            $('#businessTypeTabs .business-type-tab[data-business-type="' + activeBusinessType + '"]').addClass('active');
            refreshCategoryTabVisibility();
            if (activeCategory !== 'all') {
                const $match = $('#itemsCategorySheet .app-bottom-sheet__option[data-category="' + activeCategory + '"]');
                if ($match.length && $match.attr('data-business-type') && $match.attr('data-business-type') !== activeBusinessType && activeBusinessType !== 'all') {
                    activeCategory = 'all';
                    $('#itemsCategoryPickerLabel').text('All categories');
                }
            }
            syncSheetOptions();
            refreshList();
            if (typeof window.closeBottomSheet === 'function') {
                window.closeBottomSheet('itemsDeptSheet');
            }
        });

        $(document).on('click', '#itemsCategorySheet .app-bottom-sheet__option', function () {
            if (!$(this).is(':visible')) {
                return;
            }
            activeCategory = String($(this).attr('data-category') || 'all');
            const label = $(this).clone().children().remove().end().text().trim();
            $('#itemsCategoryPickerLabel').text(label || 'All categories');
            $('#categoryTabs .category-tab').removeClass('active');
            $('#categoryTabs .category-tab[data-category="' + activeCategory + '"]').addClass('active');
            syncSheetOptions();
            refreshList();
            if (typeof window.closeBottomSheet === 'function') {
                window.closeBottomSheet('itemsCategorySheet');
            }
        });

        syncSheetOptions();
    });
    </script>
@endsection
