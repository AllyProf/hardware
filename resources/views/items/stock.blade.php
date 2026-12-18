@extends('layouts.app')

@section('title', __('stock.title'))

@section('styles')
<style>
    .font-weight-extra-bold { font-weight: 800; }
    .smallest { font-size: 11px; }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    .line-clamp-1 { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
    .shadow-xs { box-shadow: 0 2px 4px rgba(0,0,0,0.05); }

    .inventory-item-card {
        border-radius: 15px;
        border: 1px solid #f0f0f0;
        background: #fff;
        display: flex;
        flex-direction: column;
        position: relative;
    }

    .inventory-item-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.08) !important;
        border-color: rgba(148, 0, 0, 0.15);
    }

    .transition-all { transition: all 0.3s ease; }

    .filter-pill {
        border-radius: 20px;
        padding: 6px 16px;
        font-weight: 600;
        font-size: 11px;
        transition: all 0.2s;
        white-space: nowrap;
    }

    .filter-pill.active {
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        transform: scale(1.05);
    }

    .filter-pill[data-filter-type="category"].active { background-color: #940000; border-color: #940000; color: white !important; }
    .filter-pill[data-filter="low_stock"].active { background-color: #dc3545 !important; border-color: #dc3545 !important; color: white !important; }
    .filter-pill[data-filter-type="business"].active { background-color: #343a40 !important; border-color: #343a40 !important; color: white !important; }

    .category-tabs-wrapper {
        width: 100%;
        max-width: 100%;
        min-width: 0;
    }

    #categoryContainer {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        max-width: 100%;
    }

    .stock-filters-row > [class*="col-"] {
        min-width: 0;
    }

    .stock-filter-toggle[aria-expanded="true"],
    .stock-filter-toggle.has-filter { background: #940000; border-color: #940000; color: #fff; }
    .stock-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 8px; }
    @media (max-width: 991.98px) { .stock-toolbar { justify-content: flex-start; } }
    .stock-filter-panel .business-type-tabs { flex-wrap: wrap; overflow: visible; }
    .stock-filter-panel {
        border: 1px solid #e9ecef; border-radius: 10px; padding: 12px; background: #fafafa;
    }
    .stock-filter-chip {
        display: inline-flex; align-items: center; gap: 6px; margin-top: 8px;
        padding: 4px 6px 4px 12px; border-radius: 20px; background: #940000; color: #fff;
        font-size: 12px; font-weight: 600;
    }
    .stock-filter-chip-clear {
        border: 0; background: rgba(255,255,255,0.25); color: #fff; border-radius: 50%;
        width: 20px; height: 20px; line-height: 18px; padding: 0; font-size: 14px; cursor: pointer;
    }

    .product-card-wrapper { animation: fadeIn 0.3s ease-out; }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .view-btn.active { background-color: #940000 !important; border-color: #940000 !important; color: #fff !important; }

    .stock-page .stock-stats-row {
        display: grid;
        gap: 12px;
        margin-bottom: 8px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    @media (min-width: 768px) {
        .stock-page .stock-stats-row--2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1400px) {
        .stock-page .stock-stats-row {
            gap: 14px;
        }
    }
    .stock-page .stock-stat-cell {
        display: flex;
        min-width: 0;
    }
    .stock-page .stock-stat-cell .widget-small {
        width: 100%;
        min-height: 96px;
        height: 100%;
        margin-bottom: 0;
        border-radius: 8px !important;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }
    .stock-page .widget-small .icon {
        min-width: 72px;
        width: 72px;
        flex-shrink: 0;
        padding: 14px 10px !important;
        font-size: 2rem !important;
        align-self: stretch;
    }
    .stock-page .widget-small .icon .fa {
        line-height: 1;
    }
    .stock-page .widget-small .info {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-self: stretch;
        padding: 12px 14px !important;
        min-width: 0;
    }
    .stock-page .widget-small .info h4 {
        font-size: 0.7rem !important;
        line-height: 1.35;
        letter-spacing: 0.03em;
        margin: 0 0 6px !important;
        min-height: 2.7em;
        display: flex;
        align-items: flex-end;
        font-weight: 600 !important;
        text-transform: uppercase;
    }
    .stock-page .widget-small .info .stat-value {
        margin: 0;
        font-size: 1.05rem !important;
        line-height: 1.25;
        word-break: break-word;
    }
    .stock-page .widget-small .info .stat-value b {
        font-weight: 700;
    }
    .stock-page .widget-small .info .stat-meta {
        margin: 4px 0 0;
        min-height: 1.15em;
        font-size: 0.68rem;
        line-height: 1.2;
        opacity: 0.88;
    }
    .stock-page .widget-small .info .stat-meta:empty {
        min-height: 1.15em;
    }
    .stock-page .stock-mobile-bar,
    .stock-page .stock-mobile-location {
        display: none;
    }

    @media (max-width: 991.98px) {
        .stock-page {
            overflow-x: hidden;
            max-width: 100%;
        }
        .stock-page > .row {
            margin-left: 0;
            margin-right: 0;
        }
        .stock-page > .row > [class*="col-"] {
            padding-left: 0;
            padding-right: 0;
        }
        .stock-page .app-title,
        .stock-page .stock-desktop-locations,
        .stock-page .stock-filters-row,
        .stock-page .stock-toolbar,
        .stock-page hr.mb-4 {
            display: none !important;
        }
        .stock-page .stock-mobile-bar {
            display: flex;
            gap: 8px;
            margin: 0 0 10px;
        }
        .stock-page .stock-mobile-bar .form-control {
            flex: 1 1 auto;
            min-width: 0;
            height: 42px;
            border-radius: 10px;
        }
        .stock-page .stock-mobile-filter-btn,
        .stock-page .stock-mobile-add {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 42px;
            border-radius: 10px;
            padding: 0 12px;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid #e1e4e8;
            background: #f7f8fa;
            color: #212529;
        }
        .stock-page .stock-mobile-add {
            background: #1565C0;
            border-color: #1565C0;
            color: #fff;
            text-decoration: none;
        }
        .stock-page .stock-mobile-location {
            display: flex;
            margin-bottom: 10px;
        }
        .stock-page .stock-mobile-location .items-picker-btn,
        .stock-page .stock-location-picker {
            flex: 1 1 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            border: 1px solid #e1e4e8;
            background: #fff;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 13px;
            font-weight: 600;
            color: #212529;
        }
        .stock-page .stock-main-tile {
            background: transparent;
            box-shadow: none !important;
            border: 0 !important;
            padding: 0 !important;
        }
        .stock-page #inventoryList {
            display: none !important;
        }
        .stock-page #inventoryGrid {
            display: flex !important;
            flex-wrap: wrap;
            margin-left: 0 !important;
            margin-right: 0 !important;
            width: 100%;
        }
        .stock-page #inventoryGrid > [class*="col-"] {
            flex: 0 0 100%;
            max-width: 100%;
            padding-left: 0;
            padding-right: 0;
            margin-bottom: 10px !important;
        }
        .stock-page .inventory-item-card {
            background: #fff !important;
            border: 1px solid #e9ecef !important;
            border-radius: 12px !important;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06) !important;
            padding: 12px !important;
        }
        .stock-page .inventory-item-card:hover {
            transform: none;
        }
        .stock-page .inventory-item-card .expected-finance {
            display: none;
        }
        .stock-page .stock-stats-row {
            margin-left: 0;
            margin-right: 0;
        }
    }
</style>
@endsection

@section('content')
@php
  $multiBusiness = $multiBusiness ?? count($businessTypes ?? []) > 1;
  $stockLocations = $stockLocations ?? null;
  $activeStockLocation = $activeStockLocation ?? null;
  $stockPageTitle = $activeStockLocation === 'selling'
    ? __('menu.selling_stock')
    : ($activeStockLocation === 'store' ? __('menu.store_stock') : __('stock.title'));
  $stockPageSubtitle = $activeStockLocation === 'selling'
    ? 'Stock available at the counter for selling (POS).'
    : ($activeStockLocation === 'store'
      ? 'Warehouse stock. Receive here, then move items to Selling Stock.'
      : __('stock.subtitle'));
@endphp
<div class="stock-page">
<div class="app-title">
  <div>
    <h1><i class="fa fa-cubes"></i> {{ $stockPageTitle }}</h1>
    <p>{{ $stockPageSubtitle }}</p>
  </div>
  <ul class="app-breadcrumb breadcrumb">
    @include('layouts.partials._breadcrumb_manual')
    <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
    <li class="breadcrumb-item"><a href="{{ url('/home') }}">{{ __('menu.dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('items.index') }}">{{ __('menu.items') }}</a></li>
    <li class="breadcrumb-item">{{ $stockPageTitle }}</li>
  </ul>
</div>

<div class="stock-mobile-bar">
  <input type="search" class="form-control" id="stockMobileSearch" placeholder="{{ __('stock.search.placeholder') }}" value="{{ $stockSearch ?? '' }}" autocomplete="off" data-typewriter="off">
  <button type="button" class="stock-mobile-filter-btn" data-open-sheet="stockFilterSheet">
    <i class="fa fa-filter"></i>
  </button>
  @can('receive_stock')
  <a href="{{ route('receivings.create') }}" class="stock-mobile-add"><i class="fa fa-plus"></i></a>
  @endcan
</div>
@if($stockLocations)
<div class="stock-mobile-location">
  <button type="button" class="stock-location-picker" data-open-sheet="stockLocationSheet">
    <span>{{ $activeStockLocation === 'selling' ? __('menu.selling_stock') : __('menu.store_stock') }}</span>
    <i class="fa fa-chevron-down"></i>
  </button>
</div>
@endif

@if($stockLocations)
<div class="mb-3 stock-desktop-locations">
  <div class="btn-group" role="group" aria-label="Stock location">
    <a href="{{ route('items.stock', ['location' => 'store']) }}"
       class="btn btn-sm {{ $activeStockLocation === 'store' ? 'btn-primary' : 'btn-outline-primary' }}"
       style="{{ $activeStockLocation === 'store' ? 'background:#1565C0;border-color:#1565C0;' : 'color:#1565C0;border-color:#1565C0;' }}">
      <i class="fa fa-archive"></i> {{ __('menu.store_stock') }}
    </a>
    <a href="{{ route('items.stock', ['location' => 'selling']) }}"
       class="btn btn-sm {{ $activeStockLocation === 'selling' ? 'btn-primary' : 'btn-outline-primary' }}"
       style="{{ $activeStockLocation === 'selling' ? 'background:#1565C0;border-color:#1565C0;' : 'color:#1565C0;border-color:#1565C0;' }}">
      <i class="fa fa-shopping-basket"></i> {{ __('menu.selling_stock') }}
    </a>
  </div>
  @if($activeStockLocation === 'store')
    <a href="{{ route('branch-transfers.create') }}" class="btn btn-sm btn-outline-secondary ml-2">
      <i class="fa fa-exchange"></i> {{ __('menu.supply_to_branch') }}
    </a>
  @endif
</div>
@endif

<!-- Statistics -->
<div class="stock-stats-row stock-stats-row--2">
  <div class="stock-stat-cell">
    <div class="widget-small primary coloured-icon">
      <i class="icon fa fa-cubes fa-3x"></i>
      <div class="info">
        <h4>{{ __('stock.stats.total_items') }}</h4>
        <p class="stat-value"><b>{{ $stats['total_items'] }}</b></p>
        <p class="stat-meta"></p>
      </div>
    </div>
  </div>
  <div class="stock-stat-cell">
    <div class="widget-small warning coloured-icon">
      <i class="icon fa fa-exclamation-triangle fa-3x"></i>
      <div class="info">
        <h4>{{ __('stock.stats.low_stock_items') }}</h4>
        <p class="stat-value"><b>{{ $stats['low_stock'] }}</b></p>
        <p class="stat-meta"><small>{{ __('stock.stats.from_settings') }}</small></p>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="tile shadow-sm border-0 stock-main-tile" style="border-radius: 15px;">
      @php
        $activeCategoryFilter = $activeCategoryFilter ?? 'all';
        $stockSearch = $stockSearch ?? '';
        $stockQueryBase = array_filter([
          'location' => $activeStockLocation,
          'q' => $stockSearch !== '' ? $stockSearch : null,
        ], fn ($v) => $v !== null && $v !== '');
        $stockHasRows = method_exists($stockItems, 'total')
          ? $stockItems->total() > 0
          : $stockItems->count() > 0;
        $stockHasAnyInventory = ($stats['total_items'] ?? 0) > 0 || $stockHasRows || $stockSearch !== '' || ($activeCategoryFilter !== 'all');
      @endphp
      <!-- Search, Filters & Actions -->
      <div class="row mb-4 stock-filters-row align-items-center">
        <div class="col-lg-5 mb-2 mb-lg-0">
          <form method="GET" action="{{ route('items.stock') }}" class="form-group mb-0" id="stockSearchForm">
            @if($activeStockLocation)
              <input type="hidden" name="location" value="{{ $activeStockLocation }}">
            @endif
            @if($activeCategoryFilter !== 'all')
              <input type="hidden" name="category" value="{{ $activeCategoryFilter }}">
            @endif
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text"><i class="fa fa-search"></i></span>
              </div>
              <input type="text" name="q" id="inventorySearch" class="form-control" value="{{ $stockSearch }}" placeholder="{{ __('stock.search.placeholder') }}" autocomplete="off">
              <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary stock-filter-toggle {{ $activeCategoryFilter !== 'all' ? 'has-filter' : '' }}" id="stockFilterToggle"
                        data-toggle="collapse" data-target="#stockFilterPanel" aria-expanded="{{ $activeCategoryFilter !== 'all' ? 'true' : 'false' }}" aria-controls="stockFilterPanel"
                        title="{{ __('stock.filters.quick_categories') }}">
                  <i class="fa fa-filter"></i>
                </button>
              </div>
            </div>
          </form>
        </div>
        <div class="col-lg-7">
          <div class="stock-toolbar">
            @if($stockHasAnyInventory)
            <a href="{{ route('items.stock.export.pdf', array_filter(array_merge($stockQueryBase, ['category' => $activeCategoryFilter !== 'all' ? $activeCategoryFilter : null]))) }}" class="btn btn-sm btn-outline-danger" style="border-color:#940000;color:#940000;">
              <i class="fa fa-file-pdf-o"></i> {{ __('stock.export.pdf') }}
            </a>
            <a href="{{ route('items.stock.export.excel', array_filter(array_merge($stockQueryBase, ['category' => $activeCategoryFilter !== 'all' ? $activeCategoryFilter : null]))) }}" class="btn btn-sm btn-outline-success">
              <i class="fa fa-file-excel-o"></i> {{ __('stock.export.excel') }}
            </a>
            @endif
            <div class="btn-group" role="group">
              <button type="button" class="btn btn-sm btn-outline-secondary view-btn" data-view="grid">
                <i class="fa fa-th"></i>
              </button>
              <button type="button" class="btn btn-sm btn-outline-secondary active view-btn" data-view="list">
                <i class="fa fa-list"></i>
              </button>
            </div>
            @can('receive_stock')
            <a href="{{ route('receivings.create') }}" class="btn btn-primary btn-sm shadow-sm">
              <i class="fa fa-truck"></i> {{ __('stock.new_stock_in') }}
            </a>
            @endcan
            <a href="{{ route('items.index') }}" class="btn btn-secondary btn-sm shadow-sm">
              <i class="fa fa-arrow-left"></i> {{ __('stock.back') }}
            </a>
          </div>
        </div>
        <div class="col-12">
          @if($activeCategoryFilter !== 'all' || $stockSearch !== '')
          <span class="stock-filter-chip" id="stockFilterChip">
            <i class="fa fa-filter"></i>
            <span id="stockFilterChipLabel">
              @if($stockSearch !== '')“{{ $stockSearch }}”@endif
              @if($stockSearch !== '' && $activeCategoryFilter !== 'all') · @endif
              @if($activeCategoryFilter === 'low_stock'){{ __('stock.filters.low_stock') }}
              @elseif($activeCategoryFilter !== 'all'){{ strtoupper(str_replace('-', ' ', $activeCategoryFilter)) }}
              @endif
            </span>
            <a href="{{ route('items.stock', array_filter(['location' => $activeStockLocation])) }}" class="stock-filter-chip-clear" id="stockFilterClear" title="Clear filter">&times;</a>
          </span>
          @endif
        </div>
        <div class="col-12 collapse {{ $activeCategoryFilter !== 'all' ? 'show' : '' }}" id="stockFilterPanel">
          <div class="stock-filter-panel mt-3">
          @if($multiBusiness)
          <label class="control-label font-weight-bold small text-muted mb-2">Business Type</label>
          <div class="business-type-tabs mb-3" id="businessTypeTabs">
            <button type="button" class="business-type-tab active" data-business-type="all">
              <i class="fa fa-th-large"></i> {{ __('stock.all') }}
            </button>
            @foreach($businessTypes as $type)
            <button type="button" class="business-type-tab" data-business-type="{{ $type['key'] }}">
              <i class="fa {{ $type['icon'] }}"></i> {{ $type['label'] }}
            </button>
            @endforeach
          </div>
          @endif
          <label class="control-label font-weight-bold small text-muted mb-2">{{ __('stock.filters.quick_categories') }}</label>
          <div class="category-tabs-wrapper">
            <div id="categoryContainer">
              <a href="{{ route('items.stock', array_filter(['location' => $activeStockLocation, 'q' => $stockSearch !== '' ? $stockSearch : null])) }}"
                 class="btn btn-sm {{ $activeCategoryFilter === 'all' ? 'btn-primary active' : 'btn-outline-primary' }} filter-pill"
                 data-filter="all" data-filter-type="category">
                {{ __('stock.filters.all_items') }}
              </a>
              <a href="{{ route('items.stock', array_filter(['location' => $activeStockLocation, 'category' => 'low_stock', 'q' => $stockSearch !== '' ? $stockSearch : null])) }}"
                 class="btn btn-sm {{ $activeCategoryFilter === 'low_stock' ? 'btn-danger active' : 'btn-outline-danger' }} filter-pill"
                 data-filter="low_stock" data-filter-type="category">
                <i class="fa fa-exclamation-triangle"></i> {{ __('stock.filters.low_stock') }}
              </a>
              @foreach($categoryFilters as $cat)
                <a href="{{ route('items.stock', array_filter(['location' => $activeStockLocation, 'category' => $cat['slug'], 'q' => $stockSearch !== '' ? $stockSearch : null])) }}"
                   class="btn btn-sm {{ $activeCategoryFilter === $cat['slug'] ? 'btn-primary active' : 'btn-outline-primary' }} filter-pill"
                   data-filter="{{ $cat['slug'] }}"
                   data-filter-type="category"
                   data-business-type="{{ $cat['business_type_key'] }}">
                  {{ strtoupper($cat['name']) }}
                </a>
              @endforeach
            </div>
          </div>
          </div>
        </div>
      </div>

      <hr class="mb-4">

      <div class="tile-body" id="stockResultsContainer">
        @if($stockHasRows)

          <!-- Grid View -->
          <div class="row mt-2 d-none" id="inventoryGrid">
            @foreach($stockItems as $item)
            @php
              $searchName = strtolower($item['name'] . ' ' . $item['sku'] . ' ' . $item['brand'] . ' ' . $item['category']);
            @endphp
            <div class="col-md-4 col-lg-3 mb-4 product-card-wrapper"
                 data-category="{{ $item['category_slug'] }}"
                 data-business-type="{{ $item['business_type_key'] }}"
                 data-name="{{ $searchName }}"
                 data-item-id="{{ $item['id'] }}">

              <div class="tile p-3 h-100 mb-0 shadow-sm border-0 inventory-item-card transition-all"
                   style="border-radius: 15px; {{ $item['status_color'] === 'warning' ? 'background-color: #fffde7 !important;' : '' }}">
                @if($item['is_low_stock'])
                  <div class="badge badge-warning position-absolute" style="top: 10px; right: 10px; z-index: 5;">{{ __('stock.card.low_stock') }}</div>
                @endif

                <div class="mb-2 pr-4">
                  <h6 class="font-weight-bold text-primary mb-1 line-clamp-1" title="{{ $item['name'] }}">{{ $item['name'] }}</h6>
                  <span class="badge badge-light border smallest">{{ $item['category'] }}</span>
                  @if($item['brand'])
                    <span class="text-muted smallest ml-1">{{ $item['brand'] }}</span>
                  @endif
                </div>

                <div class="mb-3">
                  <div class="bg-white border rounded p-2 shadow-xs">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <div class="smallest text-muted text-uppercase font-weight-bold">{{ __('stock.card.available') }}</div>
                    </div>
                    <div class="h6 mb-0 font-weight-bold text-{{ $item['status_color'] }}">
                      {{ $item['stock_display'] }}
                    </div>
                  </div>
                </div>

                <div class="row no-gutters mb-3 text-center bg-white rounded border py-2 shadow-xs">
                  @if($canViewValue)
                  <div class="col-6 border-right">
                    <div class="smallest text-muted">{{ __('stock.card.buying_price') }}</div>
                    <div class="font-weight-bold {{ $item['cost_price'] > 0 ? 'text-dark' : 'text-muted' }}">
                      {{ $item['cost_price'] > 0 ? money($item['cost_price']) : __('stock.card.not_set') }}
                    </div>
                  </div>
                  @endif
                  <div class="{{ $canViewValue ? 'col-6' : 'col-12' }}">
                    @if($item['has_multi_packaging'])
                      <div class="smallest text-muted mb-1">{{ __('stock.card.selling_prices') }}</div>
                      @foreach($item['packaging_prices'] as $pkgPrice)
                        <div class="smallest {{ $loop->last ? 'mb-0' : 'mb-1' }}">
                          <strong>{{ $pkgPrice['name'] }}</strong>
                          @if($pkgPrice['quantity_per_unit'] > 1)
                            <span class="text-muted">({{ $pkgPrice['quantity_per_unit'] }} {{ __('stock.card.pcs') }})</span>
                          @endif
                          :
                          <span class="font-weight-bold {{ $pkgPrice['selling_price'] > 0 ? 'text-dark' : 'text-muted' }}">
                            {{ $pkgPrice['selling_price'] > 0 ? money($pkgPrice['selling_price']) : __('stock.card.not_set') }}
                          </span>
                        </div>
                      @endforeach
                    @else
                      <div class="smallest text-muted">{{ __('stock.card.selling_price') }}</div>
                      <div class="font-weight-bold {{ $item['selling_price'] > 0 ? 'text-dark' : 'text-muted' }}">
                        {{ $item['selling_price'] > 0 ? money($item['selling_price']) : __('stock.card.not_set') }}
                      </div>
                    @endif
                  </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-auto flex-wrap">
                  @if($canViewValue)
                  <div class="smallest mb-2 expected-finance">
                    <div class="mb-1">
                      <span class="text-muted">{{ __('stock.card.expected_revenue') }}</span><br>
                      @if($item['expected_revenue'] > 0)
                        <strong class="text-primary">{{ money($item['expected_revenue']) }}</strong>
                      @else
                        <strong class="text-muted">—</strong>
                      @endif
                    </div>
                    <div>
                      <span class="text-muted">{{ __('stock.card.expected_profit') }}</span><br>
                      @if($item['expected_profit'] != 0)
                        <strong class="text-success">{{ money($item['expected_profit']) }}</strong>
                      @else
                        <strong class="text-muted">—</strong>
                      @endif
                    </div>
                  </div>
                  @endif
                  <a href="{{ $item['history_url'] }}" class="btn btn-sm btn-outline-primary ml-auto" title="{{ __('stock.card.view_history') }}">
                    <i class="fa fa-history"></i>
                  </a>
                </div>
              </div>
            </div>
            @endforeach
          </div>

          <!-- List View -->
          <div id="inventoryList" class="table-responsive mt-2">
            <table class="table table-hover table-bordered shadow-sm" style="border-radius: 10px; overflow: hidden;">
              <thead class="bg-light">
                <tr>
                  <th>{{ __('tables.columns.item_name') }}</th>
                  <th>{{ __('tables.columns.brand_category') }}</th>
                  <th>{{ __('tables.columns.unit') }}</th>
                  <th>{{ __('tables.columns.current_stock') }}</th>
                  @if($canViewValue)
                  <th>{{ __('tables.columns.buying_price') }}</th>
                  @endif
                  <th>{{ __('tables.columns.selling_price') }}</th>
                  @if($canViewValue)
                  <th>{{ __('stock.export.col_expected_revenue') }}</th>
                  <th>{{ __('stock.export.col_expected_profit') }}</th>
                  @endif
                  <th>{{ __('tables.columns.status') }}</th>
                  <th>{{ __('tables.columns.actions') }}</th>
                </tr>
              </thead>
              <tbody>
                @foreach($stockItems as $item)
                @php
                  $searchName = strtolower($item['name'] . ' ' . $item['sku'] . ' ' . $item['brand'] . ' ' . $item['category']);
                  $statusLabel = $item['is_low_stock'] ? __('stock.status.low_stock') : __('stock.status.in_stock');
                @endphp
                <tr class="product-card-wrapper"
                    data-category="{{ $item['category_slug'] }}"
                    data-business-type="{{ $item['business_type_key'] }}"
                    data-name="{{ $searchName }}"
                    data-item-id="{{ $item['id'] }}">
                  <td>
                    <strong class="text-primary">{{ $item['name'] }}</strong>
                  </td>
                  <td>
                    @if($item['brand'])<strong>{{ $item['brand'] }}</strong><br>@endif
                    <span class="badge badge-light border smallest text-muted">{{ $item['category'] }}</span>
                  </td>
                  <td><span class="badge badge-secondary">{{ $item['unit'] }}</span></td>
                  <td>
                    <strong class="text-{{ $item['status_color'] }}">{{ $item['stock_display'] }}</strong>
                  </td>
                  @if($canViewValue)
                  <td>
                    {{ $item['cost_price'] > 0 ? money($item['cost_price']) : __('stock.card.not_set') }}
                  </td>
                  @endif
                  <td>
                    @if($item['has_multi_packaging'])
                      @foreach($item['packaging_prices'] as $pkgPrice)
                        <div class="smallest {{ $loop->last ? 'mb-0' : 'mb-1' }}">
                          <strong>{{ $pkgPrice['name'] }}</strong>
                          @if($pkgPrice['quantity_per_unit'] > 1)
                            <span class="text-muted">({{ $pkgPrice['quantity_per_unit'] }} {{ __('stock.card.pcs') }})</span>
                          @endif
                          :
                          {{ $pkgPrice['selling_price'] > 0 ? money($pkgPrice['selling_price']) : __('stock.card.not_set') }}
                        </div>
                      @endforeach
                    @else
                      {{ $item['selling_price'] > 0 ? money($item['selling_price']) : __('stock.card.not_set') }}
                    @endif
                  </td>
                  @if($canViewValue)
                  <td>
                    @if($item['expected_revenue'] > 0)
                      <strong class="text-primary">{{ money($item['expected_revenue']) }}</strong>
                    @else
                      <span class="text-muted">—</span>
                    @endif
                  </td>
                  <td>
                    @if($item['expected_profit'] != 0)
                      <strong class="text-success">{{ money($item['expected_profit']) }}</strong>
                    @else
                      <span class="text-muted">—</span>
                    @endif
                  </td>
                  @endif
                  <td><span class="badge badge-{{ $item['status_color'] }}">{{ $statusLabel }}</span></td>
                  <td class="text-center">
                    <a href="{{ $item['history_url'] }}" class="btn btn-sm btn-outline-primary" title="{{ __('stock.card.view_history') }}">
                      <i class="fa fa-history"></i>
                    </a>
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          @if(method_exists($stockItems, 'links'))
          <div class="d-flex justify-content-between align-items-center flex-wrap mt-3 mb-2">
            <div class="text-muted small mb-2 mb-md-0">
              Showing
              <strong>{{ $stockItems->firstItem() }}</strong>–<strong>{{ $stockItems->lastItem() }}</strong>
              of
              <strong>{{ $stockItems->total() }}</strong>
            </div>
            <div>
              {{ $stockItems->links('pagination::bootstrap-4') }}
            </div>
          </div>
          @endif

        @else
          <div class="alert alert-info py-4 text-center shadow-xs" style="border-radius: 15px;">
            <i class="fa fa-info-circle fa-2x mb-3"></i>
            @if($stockSearch !== '' || $activeCategoryFilter !== 'all')
            <h4>{{ __('No matching stock items') }}</h4>
            <p class="text-muted mb-0">{{ __('Try another search or clear the category filter.') }}</p>
            <a href="{{ route('items.stock', array_filter(['location' => $activeStockLocation])) }}" class="btn btn-outline-primary mt-3">{{ __('Clear filters') }}</a>
            @elseif(!empty($activeBranchName))
            <h4>{{ __('stock.empty.branch_title', ['branch' => $activeBranchName]) }}</h4>
            <p class="text-muted mb-0">{{ __('stock.empty.branch_text') }}</p>
            @can('receive_stock')
            <a href="{{ route('receivings.create') }}" class="btn btn-primary mt-3"><i class="fa fa-truck"></i> {{ __('stock.record_stock_in') }}</a>
            @endcan
            @else
            <h4>{{ __('stock.empty.general_title') }}</h4>
            <p class="text-muted mb-0">{{ __('stock.empty.general_text') }}</p>
            @can('receive_stock')
            <a href="{{ route('receivings.create') }}" class="btn btn-primary mt-3"><i class="fa fa-truck"></i> {{ __('stock.record_stock_in') }}</a>
            @endcan
            @endif
          </div>
        @endif
      </div>
    </div>
  </div>
</div>
</div>{{-- .stock-page --}}

@if($stockLocations)
<div class="app-bottom-sheet" id="stockLocationSheet">
  <div class="app-bottom-sheet__backdrop"></div>
  <div class="app-bottom-sheet__panel">
    <div class="app-bottom-sheet__handle"></div>
    <div class="app-bottom-sheet__title">Stock location</div>
    <a class="app-bottom-sheet__option {{ $activeStockLocation === 'store' ? 'is-active' : '' }}" href="{{ route('items.stock', ['location' => 'store']) }}">
      {{ __('menu.store_stock') }} <i class="fa fa-check"></i>
    </a>
    <a class="app-bottom-sheet__option {{ $activeStockLocation === 'selling' ? 'is-active' : '' }}" href="{{ route('items.stock', ['location' => 'selling']) }}">
      {{ __('menu.selling_stock') }} <i class="fa fa-check"></i>
    </a>
  </div>
</div>
@endif

<div class="app-bottom-sheet" id="stockFilterSheet">
  <div class="app-bottom-sheet__backdrop"></div>
  <div class="app-bottom-sheet__panel">
    <div class="app-bottom-sheet__handle"></div>
    <div class="app-bottom-sheet__title">{{ __('stock.filters.quick_categories') }}</div>
    <a class="app-bottom-sheet__option {{ ($activeCategoryFilter ?? 'all') === 'all' ? 'is-active' : '' }}"
       href="{{ route('items.stock', array_filter(['location' => $activeStockLocation, 'q' => ($stockSearch ?? '') !== '' ? $stockSearch : null])) }}">
      {{ __('stock.filters.all_items') }} <i class="fa fa-check"></i>
    </a>
    <a class="app-bottom-sheet__option {{ ($activeCategoryFilter ?? '') === 'low_stock' ? 'is-active' : '' }}"
       href="{{ route('items.stock', array_filter(['location' => $activeStockLocation, 'category' => 'low_stock', 'q' => ($stockSearch ?? '') !== '' ? $stockSearch : null])) }}">
      {{ __('stock.filters.low_stock') }} <i class="fa fa-check"></i>
    </a>
    @foreach($categoryFilters as $cat)
    <a class="app-bottom-sheet__option {{ ($activeCategoryFilter ?? '') === $cat['slug'] ? 'is-active' : '' }}"
       href="{{ route('items.stock', array_filter(['location' => $activeStockLocation, 'category' => $cat['slug'], 'q' => ($stockSearch ?? '') !== '' ? $stockSearch : null])) }}">
      {{ $cat['name'] }} <i class="fa fa-check"></i>
    </a>
    @endforeach
  </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function () {
    const hasMultipleBusinessTypes = @json($multiBusiness);
    let activeBusinessType = 'all';
    let currentView = 'list';
    let searchTimer = null;
    let activeController = null;

    function applyViewMode() {
        if (currentView === 'grid') {
            $('#inventoryGrid').removeClass('d-none');
            $('#inventoryList').addClass('d-none');
        } else {
            $('#inventoryGrid').addClass('d-none');
            $('#inventoryList').removeClass('d-none');
        }
    }

    $('.view-btn').on('click', function() {
        currentView = $(this).data('view');
        $('.view-btn').removeClass('active');
        $(this).addClass('active');
        applyViewMode();
    });

    function runLiveSearch(url) {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const $container = $('#stockResultsContainer');
        $container.css('opacity', '0.55');

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: activeController.signal
        })
        .then(function (res) { return res.text(); })
        .then(function (html) {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const newResults = doc.getElementById('stockResultsContainer');
            if (newResults) {
                $container.html(newResults.innerHTML);
                applyViewMode();
            }

            const newStats = doc.querySelector('.stock-stats-row');
            const curStats = document.querySelector('.stock-stats-row');
            if (newStats && curStats) {
                curStats.innerHTML = newStats.innerHTML;
            }

            window.history.replaceState(null, '', url);
        })
        .catch(function (err) {
            if (err.name !== 'AbortError') {
                window.location.href = url;
            }
        })
        .finally(function () {
            $container.css('opacity', '1');
        });
    }

    function buildSearchUrl() {
        const $form = $('#stockSearchForm');
        const action = $form.attr('action') || window.location.pathname;
        const params = new URLSearchParams($form.serialize());
        if (!params.get('q')) {
            params.delete('q');
        }
        params.delete('page');
        const qs = params.toString();
        return qs ? (action + '?' + qs) : action;
    }

    function filterCurrentPageClientSide(term) {
        const needle = (term || '').trim().toLowerCase();
        $('#stockResultsContainer .product-card-wrapper').each(function () {
            const haystack = String($(this).data('name') || '');
            $(this).toggle(needle === '' || haystack.indexOf(needle) !== -1);
        });
    }

    function onStockSearchInput($input) {
        const val = $input.val();
        $('#inventorySearch').val(val);
        $('#stockMobileSearch').val(val);
        filterCurrentPageClientSide(val);
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            runLiveSearch(buildSearchUrl());
        }, 250);
    }

    $('#inventorySearch, #stockMobileSearch').on('input', function () {
        onStockSearchInput($(this));
    });

    $('#stockSearchForm').on('submit', function (e) {
        e.preventDefault();
        clearTimeout(searchTimer);
        runLiveSearch(buildSearchUrl());
    });

    function syncCategoryPills() {
        if (!hasMultipleBusinessTypes) {
            return;
        }

        $('#categoryContainer .filter-pill[data-filter-type="category"]').each(function () {
            const $pill = $(this);
            const filter = $pill.data('filter');

            if (filter === 'all' || filter === 'low_stock') {
                $pill.show();
                return;
            }

            if (activeBusinessType === 'all') {
                $pill.show();
                return;
            }

            $pill.toggle(String($pill.attr('data-business-type')) === String(activeBusinessType));
        });
    }

    $('#businessTypeTabs .business-type-tab').on('click', function () {
        activeBusinessType = $(this).data('business-type');
        $('#businessTypeTabs .business-type-tab').removeClass('active');
        $(this).addClass('active');
        syncCategoryPills();
    });

    syncCategoryPills();
});
</script>
@endsection
