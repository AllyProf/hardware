@extends('layouts.app')

@section('title', 'Item History - ' . $item->name)

@section('styles')
<style>
  .history-page .history-mobile-head,
  .history-page .history-mobile-list { display: none; }

  @media (max-width: 991.98px) {
    .history-page { overflow-x: hidden; max-width: 100%; }
    .history-page > .row {
      margin-left: 0;
      margin-right: 0;
    }
    .history-page > .row > [class*="col-"] {
      padding-left: 0;
      padding-right: 0;
    }
    .history-page .app-title,
    .history-page .history-desktop-meta,
    .history-page .history-desktop-table {
      display: none !important;
    }
    .history-page .history-mobile-head {
      display: block;
      margin-bottom: 12px;
    }
    .history-page .history-mobile-name {
      font-size: 1.05rem;
      font-weight: 700;
      line-height: 1.3;
      margin: 0 0 4px;
    }
    .history-page .history-mobile-meta {
      font-size: 0.8rem;
      color: #6c757d;
    }
    .history-page .history-stats {
      margin-left: 0;
      margin-right: 0;
    }
    .history-page .history-stats > [class*="col-"] {
      padding-left: 6px;
      padding-right: 6px;
    }
    .history-page .history-mobile-list { display: block; }
    .history-page .history-card {
      background: #fff;
      border: 1px solid #e9ecef;
      border-radius: 12px;
      padding: 12px;
      margin-bottom: 10px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .history-page .history-card-top {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 6px;
    }
    .history-page .history-card-qty {
      font-weight: 700;
      white-space: nowrap;
    }
    .history-page .history-card-ref {
      font-weight: 700;
      font-size: 0.9rem;
    }
    .history-page .history-card-meta {
      font-size: 0.78rem;
      color: #6c757d;
      line-height: 1.4;
    }
    .history-page .tile {
      background: transparent;
      box-shadow: none;
      border: 0;
      padding: 0;
    }
    .history-page .tile-title { display: none; }
  }
</style>
@endsection

@section('content')
<div class="history-page">
<div class="app-title">
  <div>
    <h1><i class="fa fa-history"></i> {{ $item->name }}</h1>
    <p>Stock movement history — receiving, sales, losses, and who handled each transaction</p>
  </div>
  <a href="{{ route('items.stock') }}" class="btn btn-secondary"><i class="fa fa-arrow-left"></i> Back to Stock</a>
</div>

<div class="history-mobile-head">
  <div class="history-mobile-name">{{ $item->name }}</div>
  <div class="history-mobile-meta">
    {{ $item->category->name ?? 'N/A' }}
    @if($item->sku) · {{ $item->sku }}@endif
    · {{ $unitName }}
  </div>
</div>

<div class="row mb-3 history-stats">
  <div class="col-6 col-md-3">
    <div class="widget-small primary coloured-icon">
      <i class="icon fa fa-arrow-down fa-3x"></i>
      <div class="info">
        <h4>Total Received</h4>
        <p><b>{{ fmod($stats['total_received'], 1.0) === 0.0 ? (int) $stats['total_received'] : number_format($stats['total_received'], 2) }}</b> {{ $unitName }}(s)</p>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="widget-small danger coloured-icon">
      <i class="icon fa fa-arrow-up fa-3x"></i>
      <div class="info">
        <h4>Total Sold</h4>
        <p><b>{{ fmod($stats['total_sold'], 1.0) === 0.0 ? (int) $stats['total_sold'] : number_format($stats['total_sold'], 2) }}</b> {{ $unitName }}(s)</p>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="widget-small warning coloured-icon">
      <i class="icon fa fa-minus-circle fa-3x"></i>
      <div class="info">
        <h4>Total Lost</h4>
        <p><b>{{ fmod($stats['total_lost'] ?? 0, 1.0) === 0.0 ? (int) ($stats['total_lost'] ?? 0) : number_format($stats['total_lost'] ?? 0, 2) }}</b> {{ $unitName }}(s)</p>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="widget-small info coloured-icon">
      <i class="icon fa fa-cubes fa-3x"></i>
      <div class="info">
        <h4>Current Stock</h4>
        <p><b>{{ fmod($stats['current_stock'], 1.0) === 0.0 ? (int) $stats['current_stock'] : number_format($stats['current_stock'], 2) }}</b> {{ $unitName }}(s)</p>
      </div>
    </div>
  </div>
</div>

<div class="row mb-3 history-desktop-meta">
  <div class="col-md-12">
    <div class="tile">
      <div class="tile-body py-2">
        <strong>Category:</strong> {{ $item->category->name ?? 'N/A' }}
        &nbsp;|&nbsp;
        <strong>SKU:</strong> {{ $item->sku }}
        &nbsp;|&nbsp;
        <strong>Unit:</strong> {{ $unitName }}
      </div>
    </div>
  </div>
</div>

<div class="history-mobile-list">
  @forelse($movements as $movement)
  <a class="history-card d-block text-dark" href="{{ $movement['reference_url'] }}" style="text-decoration:none;">
    <div class="history-card-top">
      <div>
        <span class="badge badge-{{ $movement['badge'] }}">{{ $movement['type_label'] }}</span>
        <div class="history-card-ref mt-1">{{ $movement['reference'] }}</div>
      </div>
      <div class="history-card-qty {{ $movement['quantity_class'] }}">
        {{ $movement['quantity_label'] }} {{ $movement['quantity_unit'] ?? $unitName }}
      </div>
    </div>
    <div class="history-card-meta">
      {{ \Carbon\Carbon::parse($movement['date'])->format('M d, Y') }}
      @if($movement['time']) · {{ $movement['time'] }}@endif
      · {{ $movement['by'] }}
      @if($movement['party'])<br>{{ $movement['party_label'] }}: {{ $movement['party'] }}@endif
      @if($movement['details'])<br>{{ $movement['details'] }}@endif
      @if($movement['status']) · {{ $movement['status'] }}@endif
    </div>
  </a>
  @empty
  <p class="text-center text-muted py-4 mb-0">No stock movements recorded for this item yet.</p>
  @endforelse
</div>

<div class="row history-desktop-table">
  <div class="col-md-12">
    <div class="tile">
      <h3 class="tile-title">Movement History</h3>
      <div class="tile-body">
        <table class="table table-hover table-bordered" id="historyTable">
          <thead>
            <tr>
              <th>{{ __('tables.columns.date') }}</th>
              <th>{{ __('tables.columns.time') }}</th>
              <th>Type</th>
              <th>{{ __('tables.columns.reference') }}</th>
              <th>Qty Change</th>
              <th>By (Staff)</th>
              <th>Supplier / Customer</th>
              <th>{{ __('tables.columns.details') }}</th>
              <th>{{ __('tables.columns.status') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach($movements as $movement)
              <tr>
                <td>{{ \Carbon\Carbon::parse($movement['date'])->format('M d, Y') }}</td>
                <td>{{ $movement['time'] ?: '—' }}</td>
                <td><span class="badge badge-{{ $movement['badge'] }}">{{ $movement['type_label'] }}</span></td>
                <td>
                  <a href="{{ $movement['reference_url'] }}">{{ $movement['reference'] }}</a>
                </td>
                <td class="font-weight-bold {{ $movement['quantity_class'] }}">{{ $movement['quantity_label'] }} {{ $movement['quantity_unit'] ?? $unitName }}(s)</td>
                <td>{{ $movement['by'] }}</td>
                <td>
                  <small class="text-muted d-block">{{ $movement['party_label'] }}</small>
                  {{ $movement['party'] }}
                </td>
                <td>{{ $movement['details'] }}</td>
                <td>{{ $movement['status'] }}</td>
              </tr>
            @endforeach
            @if($movements->isEmpty())
              <tr>
                <td colspan="9" class="text-center">No stock movements recorded for this item yet.</td>
              </tr>
            @endif
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</div>
@endsection

@section('scripts')
    <script type="text/javascript" src="{{ asset('panel-assets/js/plugins/jquery.dataTables.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('panel-assets/js/plugins/dataTables.bootstrap.min.js') }}"></script>
    <script type="text/javascript">
        if (window.matchMedia('(min-width: 992px)').matches) {
            $('#historyTable').DataTable({
                order: [[0, 'desc'], [1, 'desc']],
                pageLength: 25
            });
        }
    </script>
@endsection
