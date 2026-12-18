@extends('layouts.app')

@section('title', __('pages.receivings.title'))

@section('styles')
<style>
  .receivings-page .receiving-ref-cell strong { display: block; line-height: 1.35; }
  .receivings-page .receiving-mobile-meta { margin-top: 5px; line-height: 1.45; }
  .receivings-page .receiving-actions .dropdown-item { font-size: 13px; }
  .receivings-page .receiving-actions .dropdown-item i { width: 16px; margin-right: 6px; }
  .receivings-page .recv-mobile-bar,
  .receivings-page .recv-mobile-list { display: none; }

  @media (max-width: 991.98px) {
    .receivings-page { overflow-x: hidden; max-width: 100%; }
    .receivings-page .app-title,
    .receivings-page .tile-title-w-btn,
    .receivings-page #receivingsFilterForm,
    .receivings-page .receivings-desktop-table {
      display: none !important;
    }
    .receivings-page .tile {
      background: transparent;
      box-shadow: none;
      border: 0;
      padding: 0;
    }
    .receivings-page .recv-mobile-bar {
      display: flex;
      gap: 8px;
      margin-bottom: 12px;
    }
    .receivings-page .recv-filter-btn,
    .receivings-page .recv-add-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      height: 42px;
      border-radius: 10px;
      padding: 0 14px;
      font-size: 13px;
      font-weight: 700;
    }
    .receivings-page .recv-filter-btn {
      flex: 1 1 auto;
      border: 1px solid #e1e4e8;
      background: #fff;
      color: #212529;
    }
    .receivings-page .recv-add-btn {
      background: #1565C0;
      color: #fff;
      text-decoration: none;
    }
    .receivings-page .recv-mobile-list { display: block; }
    .receivings-page .recv-card {
      background: #fff;
      border: 1px solid #e9ecef;
      border-radius: 12px;
      padding: 12px;
      margin-bottom: 10px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .receivings-page .recv-card-top {
      display: flex;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 6px;
    }
    .receivings-page .recv-card-ref { font-weight: 700; }
    .receivings-page .recv-card-meta { font-size: 0.8rem; color: #6c757d; line-height: 1.4; }
    .receivings-page .recv-card-actions { display: flex; gap: 8px; margin-top: 10px; padding-top: 8px; border-top: 1px solid #f0f0f0; }
    .receivings-page .recv-card-actions .btn { flex: 1; min-height: 36px; }
  }
</style>
@endsection

@section('content')
@php
  $activePeriod = $dateFilter['period'] ?? 'all';
  $exportQuery = request()->only(['period', 'start_date', 'end_date', 'status', 'business_type']);
@endphp

<div class="receivings-page">
<div class="app-title">
  <div>
    <h1><i class="fa fa-truck"></i> {{ __('pages.receivings.title') }}</h1>
    <p>{{ __('pages.receivings.subtitle') }}</p>
  </div>
  <div>
    @can('receive_stock')
    <a href="{{ route('receivings.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> {{ __('pages.receivings.new_stock_in') }}</a>
    @endcan
    @canany(['supply_to_branch', 'receive_branch_supply'])
    <a href="{{ route('branch-transfers.index') }}" class="btn btn-outline-primary ml-2"><i class="fa fa-exchange"></i> {{ __('menu.supply_to_branch') }}</a>
    @endcanany
  </div>
</div>

@if($multiBusiness ?? false)
<div class="alert alert-light border mb-3 py-2">
  <i class="fa fa-info-circle text-primary"></i>
  <strong>{{ __('pages.receivings.multi_department') }}</strong> {{ __('pages.receivings.multi_department_hint') }}
</div>
@endif

<div class="row">
  <div class="col-md-12">
    <div class="tile">
      <div class="tile-title-w-btn">
        <h3 class="tile-title">{{ __('pages.receivings.title') }} <small class="text-muted">({{ __('tables.counts.records', ['count' => $receivings->count()]) }})</small></h3>
        <p class="mb-0">
          @if($receivings->count() > 0)
          <a href="{{ route('receivings.export.pdf', $exportQuery) }}" class="btn btn-outline-danger btn-sm mr-1">
            <i class="fa fa-file-pdf-o"></i> {{ __('receivings.export.pdf') }}
          </a>
          <a href="{{ route('receivings.export.excel', $exportQuery) }}" class="btn btn-outline-success btn-sm">
            <i class="fa fa-file-excel-o"></i> {{ __('receivings.export.excel') }}
          </a>
          @endif
        </p>
      </div>
      <div class="tile-body">
        <div class="recv-mobile-bar">
          <button type="button" class="recv-filter-btn" data-open-sheet="recvFilterSheet">
            <i class="fa fa-filter"></i> Filters
          </button>
          @can('receive_stock')
          <a href="{{ route('receivings.create') }}" class="recv-add-btn"><i class="fa fa-plus"></i> Add</a>
          @endcan
        </div>
        <div class="recv-mobile-list">
          @forelse($receivings as $receiving)
            @php $status = ($receiving->status ?? 'completed') === 'cancelled' ? 'cancelled' : 'completed'; @endphp
            <div class="recv-card">
              <div class="recv-card-top">
                <div class="recv-card-ref">{{ $receiving->reference_no }}</div>
                @if($status === 'cancelled')
                  <span class="badge badge-secondary">{{ __('tables.status.cancelled') }}</span>
                @else
                  <span class="badge badge-success">{{ __('tables.status.completed') }}</span>
                @endif
              </div>
              <div class="recv-card-meta">
                {{ $receiving->sourceLabel() }} · {{ $receiving->branch->name ?? __('tables.misc.dash') }}<br>
                {{ \Carbon\Carbon::parse($receiving->received_date)->format('M d, Y') }} · {{ $receiving->user->name }}
              </div>
              <div class="font-weight-bold mt-1">TZS {{ number_format($receiving->total_amount, 0) }}</div>
              <div class="recv-card-actions">
                <a class="btn btn-sm btn-primary" href="{{ route('receivings.show', $receiving->id) }}"><i class="fa fa-eye"></i> View</a>
                @if($status !== 'cancelled' && $receiving->canBeCancelled())
                <form action="{{ route('receivings.cancel', $receiving->id) }}" method="POST" class="flex-fill">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-danger btn-block"
                          onclick="confirmAction(event, @json(__('tables.actions.cancel_receiving')), @json(__('tables.actions.cancel_receiving_text')))">
                    <i class="fa fa-times"></i> {{ __('tables.actions.cancel') }}
                  </button>
                </form>
                @endif
              </div>
            </div>
          @empty
            <p class="text-center text-muted py-4 mb-0">No stock-in records yet.</p>
          @endforelse
        </div>
        <form method="GET" action="{{ route('receivings.index') }}" id="receivingsFilterForm" class="row align-items-end mb-3">
          <div class="col-lg-2 col-md-4 form-group mb-lg-0">
            <label class="control-label">{{ __('receivings.filters.period') }}</label>
            <select name="period" id="periodSelect" class="form-control">
              @foreach(['all', 'today', 'weekly', 'monthly', 'yearly', 'custom'] as $periodKey)
                <option value="{{ $periodKey }}" {{ $activePeriod === $periodKey ? 'selected' : '' }}>
                  {{ __('receivings.period.'.$periodKey) }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="col-lg-2 col-md-4 form-group mb-lg-0 custom-date-fields" style="{{ $activePeriod === 'custom' ? '' : 'display:none;' }}">
            <label class="control-label">{{ __('receivings.filters.from_date') }}</label>
            <input type="date" name="start_date" class="form-control" value="{{ $dateFilter['from'] ?? request('start_date') }}">
          </div>
          <div class="col-lg-2 col-md-4 form-group mb-lg-0 custom-date-fields" style="{{ $activePeriod === 'custom' ? '' : 'display:none;' }}">
            <label class="control-label">{{ __('receivings.filters.to_date') }}</label>
            <input type="date" name="end_date" class="form-control" value="{{ $dateFilter['to'] ?? request('end_date') }}">
          </div>
          <div class="col-lg-2 col-md-4 form-group mb-lg-0">
            <label class="control-label">{{ __('tables.filters.status') }}</label>
            <select name="status" class="form-control">
              <option value="all" {{ empty($statusFilter) ? 'selected' : '' }}>{{ __('tables.filters.all_statuses') }}</option>
              <option value="completed" {{ ($statusFilter ?? '') === 'completed' ? 'selected' : '' }}>{{ __('tables.filters.completed') }}</option>
              <option value="cancelled" {{ ($statusFilter ?? '') === 'cancelled' ? 'selected' : '' }}>{{ __('tables.filters.cancelled') }}</option>
            </select>
          </div>
          @if($multiBusiness ?? false)
          <div class="col-lg-2 col-md-4 form-group mb-lg-0">
            <label class="control-label">{{ __('receivings.filters.business_type') }}</label>
            <select name="business_type" class="form-control">
              <option value="all" {{ empty($businessTypeFilter) || $businessTypeFilter === 'all' ? 'selected' : '' }}>{{ __('tables.filters.all') }}</option>
              @foreach($businessTypes as $type)
                <option value="{{ $type['key'] }}" {{ ($businessTypeFilter ?? '') === $type['key'] ? 'selected' : '' }}>{{ $type['label'] }}</option>
              @endforeach
            </select>
          </div>
          @endif
          <div class="col-lg-{{ ($multiBusiness ?? false) ? '2' : '4' }} col-md-4 form-group mb-lg-0 d-flex">
            <button type="submit" class="btn btn-primary mr-2"><i class="fa fa-filter"></i> {{ __('receivings.filters.apply') }}</button>
            <a href="{{ route('receivings.index') }}" class="btn btn-secondary">{{ __('receivings.filters.reset') }}</a>
          </div>
        </form>

        <div class="table-responsive receivings-table-wrap receivings-desktop-table">
          <table class="table table-hover table-bordered" id="sampleTable">
            <thead>
              <tr>
                <th>{{ __('tables.columns.ref_no') }}</th>
                <th class="receivings-col-hide-mobile">{{ __('tables.columns.branch') }}</th>
                <th class="receivings-col-hide-mobile">{{ __('tables.columns.supplier') }}</th>
                <th class="receivings-col-hide-mobile">{{ __('tables.columns.date') }}</th>
                <th class="receivings-col-hide-mobile">{{ __('tables.columns.total_amount') }}</th>
                <th class="receivings-col-hide-mobile">{{ __('tables.columns.received_by') }}</th>
                <th class="receivings-col-hide-mobile">{{ __('tables.columns.status') }}</th>
                <th>{{ __('tables.columns.action') }}</th>
              </tr>
            </thead>
            <tbody>
              @foreach($receivings as $receiving)
                @php
                  $status = ($receiving->status ?? 'completed') === 'cancelled' ? 'cancelled' : 'completed';
                @endphp
                <tr>
                  <td>
                    <div class="receiving-ref-cell">
                      <strong>{{ $receiving->reference_no }}</strong>
                      <div class="d-md-none receiving-mobile-meta">
                        <small class="text-muted d-block">{{ $receiving->sourceLabel() }}</small>
                        <small class="text-muted d-block">
                          {{ $receiving->branch->name ?? __('tables.misc.dash') }}
                          · {{ \Carbon\Carbon::parse($receiving->received_date)->format('M d, Y') }}
                        </small>
                        <small class="d-block font-weight-bold text-dark">TZS {{ number_format($receiving->total_amount, 2) }}</small>
                        <small class="text-muted d-block">{{ $receiving->user->name }}</small>
                        @if($status === 'cancelled')
                          <span class="badge badge-secondary mt-1">{{ __('tables.status.cancelled') }}</span>
                        @else
                          <span class="badge badge-success mt-1">{{ __('tables.status.completed') }}</span>
                        @endif
                      </div>
                    </div>
                  </td>
                  <td class="receivings-col-hide-mobile">{{ $receiving->branch->name ?? __('tables.misc.dash') }}</td>
                  <td class="receivings-col-hide-mobile">{{ $receiving->sourceLabel() }}</td>
                  <td class="receivings-col-hide-mobile" data-order="{{ \Carbon\Carbon::parse($receiving->received_date)->format('Y-m-d') }}">
                    {{ \Carbon\Carbon::parse($receiving->received_date)->format('M d, Y') }}
                  </td>
                  <td class="receivings-col-hide-mobile" data-order="{{ $receiving->total_amount }}">TZS {{ number_format($receiving->total_amount, 2) }}</td>
                  <td class="receivings-col-hide-mobile">{{ $receiving->user->name }}</td>
                  <td class="receivings-col-hide-mobile">
                    @if($status === 'cancelled')
                      <span class="badge badge-secondary">{{ __('tables.status.cancelled') }}</span>
                    @else
                      <span class="badge badge-success">{{ __('tables.status.completed') }}</span>
                    @endif
                  </td>
                  <td class="text-center receiving-actions">
                    <div class="btn-group">
                      <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="{{ __('tables.columns.actions') }}">
                        <i class="fa fa-ellipsis-v"></i>
                      </button>
                      <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" href="{{ route('receivings.show', $receiving->id) }}">
                          <i class="fa fa-eye text-info"></i> {{ __('tables.actions.view') }}
                        </a>
                        @if($status !== 'cancelled' && $receiving->canBeCancelled())
                        <div class="dropdown-divider"></div>
                        <form action="{{ route('receivings.cancel', $receiving->id) }}" method="POST">
                          @csrf
                          <button type="submit" class="dropdown-item text-danger"
                                  onclick="confirmAction(event, @json(__('tables.actions.cancel_receiving')), @json(__('tables.actions.cancel_receiving_text')))">
                            <i class="fa fa-times"></i> {{ __('tables.actions.cancel') }}
                          </button>
                        </form>
                        @endif
                      </div>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
</div>

@include('receivings.partials.cancel-prompt-form')

<div class="app-bottom-sheet" id="recvFilterSheet">
  <div class="app-bottom-sheet__backdrop"></div>
  <div class="app-bottom-sheet__panel">
    <div class="app-bottom-sheet__handle"></div>
    <div class="app-bottom-sheet__title">{{ __('receivings.filters.period') }}</div>
    <form method="GET" action="{{ route('receivings.index') }}" class="px-3 pb-2" id="recvMobileFilterForm">
      <div class="form-group">
        <label class="font-weight-bold">{{ __('receivings.filters.period') }}</label>
        <select name="period" id="recvMobilePeriod" class="form-control">
          @foreach(['all', 'today', 'weekly', 'monthly', 'yearly', 'custom'] as $periodKey)
            <option value="{{ $periodKey }}" {{ $activePeriod === $periodKey ? 'selected' : '' }}>
              {{ __('receivings.period.'.$periodKey) }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="form-group recv-mobile-custom" style="{{ $activePeriod === 'custom' ? '' : 'display:none;' }}">
        <label class="font-weight-bold">{{ __('receivings.filters.from_date') }}</label>
        <input type="date" name="start_date" class="form-control" value="{{ $dateFilter['from'] ?? request('start_date') }}">
      </div>
      <div class="form-group recv-mobile-custom" style="{{ $activePeriod === 'custom' ? '' : 'display:none;' }}">
        <label class="font-weight-bold">{{ __('receivings.filters.to_date') }}</label>
        <input type="date" name="end_date" class="form-control" value="{{ $dateFilter['to'] ?? request('end_date') }}">
      </div>
      <div class="form-group">
        <label class="font-weight-bold">{{ __('tables.filters.status') }}</label>
        <select name="status" class="form-control">
          <option value="all" {{ empty($statusFilter) ? 'selected' : '' }}>{{ __('tables.filters.all_statuses') }}</option>
          <option value="completed" {{ ($statusFilter ?? '') === 'completed' ? 'selected' : '' }}>{{ __('tables.filters.completed') }}</option>
          <option value="cancelled" {{ ($statusFilter ?? '') === 'cancelled' ? 'selected' : '' }}>{{ __('tables.filters.cancelled') }}</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-block">{{ __('receivings.filters.apply') }}</button>
      <a href="{{ route('receivings.index') }}" class="btn btn-light btn-block mt-2">{{ __('receivings.filters.reset') }}</a>
    </form>
  </div>
</div>
@endsection

@section('scripts')
@include('receivings.partials.cancel-prompt-script')
<script type="text/javascript" src="{{ asset('panel-assets/js/plugins/jquery.dataTables.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('panel-assets/js/plugins/dataTables.bootstrap.min.js') }}"></script>
<script type="text/javascript">
$(function () {
  if (window.matchMedia('(min-width: 992px)').matches) {
    $('#sampleTable').DataTable({
      order: [[3, 'desc']],
      pageLength: 25,
      lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
      columnDefs: [
        { orderable: false, targets: -1 }
      ]
    });
  }

  $('#periodSelect, #recvMobilePeriod').on('change', function () {
    const custom = $(this).val() === 'custom';
    $('.custom-date-fields').toggle(custom);
    $('.recv-mobile-custom').toggle(custom);
  });
});
</script>
@endsection
