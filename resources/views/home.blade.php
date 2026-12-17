@extends('layouts.app')

@section('title', ($isUnassignedStaffDashboard ?? false) ? __('dashboard.unassigned_title') : (($isSalesOfficerDashboard ?? false) ? __('dashboard.sales_title') : (($isOwnerDashboard ?? false) ? __('dashboard.owner_title') : __('dashboard.title'))))

@section('content')
<div class="app-title">
  <div>
      <h1>
        <i class="fa fa-{{ ($isSalesOfficerDashboard ?? false) || ($isOwnerDashboard ?? false) ? 'tachometer' : 'dashboard' }}"></i>
        @if($needsShopSetup ?? false)
          Register shop
        @elseif($isUnassignedStaffDashboard ?? false)
          {{ __('dashboard.account_setup_required') }}
        @elseif($isSalesOfficerDashboard ?? false)
          {{ __('dashboard.sales_dashboard') }}
        @elseif($isOwnerDashboard ?? false)
          {{ __('dashboard.business_dashboard') }}
        @else
          {{ __('dashboard.dashboard') }}
        @endif
      </h1>
    @if(!($needsShopSetup ?? false) && !($isOwnerDashboard ?? false) && !($isSalesOfficerDashboard ?? false))
    <p>
        @if($isUnassignedStaffDashboard ?? false)
            {{ __('dashboard.unassigned_message', ['name' => Auth::user()->name]) }}
        @else
            {{ __('dashboard.overview', ['business' => Auth::user()->business?->name ?? 'Hardware Shop']) }}
            @if(!empty($canSwitchBranch))
              <span class="badge badge-light ml-1"><i class="fa fa-map-marker"></i> {{ $activeBranchLabel ?? __('common.branch') }}</span>
            @endif
        @endif
    </p>
    @endif
  </div>
  <ul class="app-breadcrumb breadcrumb">
    @include('layouts.partials._breadcrumb_manual')
    <li class="breadcrumb-item"><i class="fa fa-home fa-lg"></i></li>
    <li class="breadcrumb-item"><a href="{{ url('/home') }}">{{ __('dashboard.breadcrumb_dashboard') }}</a></li>
    @if($isSalesOfficerDashboard ?? false)
      <li class="breadcrumb-item">{{ __('dashboard.sales_dashboard_breadcrumb') }}</li>
    @elseif($isOwnerDashboard ?? false)
      <li class="breadcrumb-item">{{ __('dashboard.business_dashboard_breadcrumb') }}</li>
    @endif
  </ul>
</div>

@if($isOwnerDashboard ?? false)
  @include('partials.subscription-renewal-banner')
@endif

@if($needsShopSetup ?? false)
  <div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
      <div class="tile">
        <h3 class="tile-title"><i class="fa fa-store"></i> Register your shop</h3>
        <div class="tile-body">
          <p class="text-muted mb-3">No shop is set up yet. Create one to start selling. Your login accounts will stay the same.</p>
          <form method="POST" action="{{ route('setup.shop') }}">
            @csrf
            <div class="form-group">
              <label class="font-weight-bold">Shop name</label>
              <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', 'Hardware Shop') }}" required>
              @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-group">
              <label class="font-weight-bold">Shop email</label>
              <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', Auth::user()->email) }}" required>
              @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label class="font-weight-bold">Phone</label>
                <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="form-group col-md-6">
                <label class="font-weight-bold">Region</label>
                <input type="text" name="region" class="form-control @error('region') is-invalid @enderror" value="{{ old('region') }}">
                @error('region')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
            <div class="form-row">
              <div class="form-group col-md-6">
                <label class="font-weight-bold">District</label>
                <input type="text" name="district" class="form-control @error('district') is-invalid @enderror" value="{{ old('district') }}">
                @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="form-group col-md-6">
                <label class="font-weight-bold">Address</label>
                <input type="text" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address') }}">
                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg">
              <i class="fa fa-check"></i> Create shop
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
@elseif($isUnassignedStaffDashboard ?? false)
  @include('home.unassigned-staff')
@elseif($isSalesOfficerDashboard ?? false)
  @include('home.sales-officer')
@elseif($isOwnerDashboard ?? false)
  @include('home.owner')
@else
  <div class="row">
    <div class="col-md-6 col-lg-3" data-tour="staff-count">
      <div class="widget-small primary coloured-icon"><i class="icon fa fa-users fa-3x"></i>
        <div class="info">
          <h4>Staff</h4>
          <p><b>{{ $staffCount ?? 0 }}</b></p>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-lg-3" data-tour="items-count">
      <div class="widget-small info coloured-icon"><i class="icon fa fa-cubes fa-3x"></i>
        <div class="info">
          <h4>Total Items</h4>
          <p><b>{{ $itemsCount ?? 0 }}</b></p>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-lg-3">
      <div class="widget-small warning coloured-icon"><i class="icon fa fa-warning fa-3x"></i>
        <div class="info">
          <h4>Low Stock</h4>
          <p><b>0</b></p>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-lg-3" data-tour="today-sales">
      <div class="widget-small danger coloured-icon"><i class="icon fa fa-money fa-3x"></i>
        <div class="info">
          <h4>Today's Sales</h4>
          <p><b>{{ money($todaySalesTotal ?? 0) }}</b></p>
        </div>
      </div>
    </div>
  </div>

  @include('home.partials.my-sales-targets')
@endif
@endsection

@section('scripts')
    @if(!($isUnassignedStaffDashboard ?? false) && !($isSalesOfficerDashboard ?? false) && !($isOwnerDashboard ?? false) && Auth::user()->role != 'super_admin')
    <script type="text/javascript" src="{{ asset('panel-assets/js/plugins/chart.js') }}"></script>
    <script type="text/javascript">
      var data = {
      	labels: ["Jan", "Feb", "Mar", "Apr", "May"],
      	datasets: [
      		{
      			label: "Sales",
      			fillColor: "rgba(220,220,220,0.2)",
      			strokeColor: "rgba(220,220,220,1)",
      			pointColor: "rgba(220,220,220,1)",
      			pointStrokeColor: "#fff",
      			pointHighlightFill: "#fff",
      			pointHighlightStroke: "rgba(220,220,220,1)",
      			data: [0, 0, 0, 0, 0]
      		}
      	]
      };
      var pdata = [
      	{
      		value: 100,
      		color: "#46BFBD",
      		highlight: "#5AD3D1",
      		label: "In Stock"
      	},
      	{
      		value: 0,
      		color:"#F7464A",
      		highlight: "#FF5A5E",
      		label: "Out of Stock"
      	}
      ]
      
      var ctxl = $("#lineChartDemo").get(0).getContext("2d");
      var lineChart = new Chart(ctxl).Line(data);
      
      var ctxp = $("#pieChartDemo").get(0).getContext("2d");
      var pieChart = new Chart(ctxp).Pie(pdata);
    </script>
    @endif
@endsection
