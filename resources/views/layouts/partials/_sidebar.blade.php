<div class="app-sidebar__overlay" data-toggle="sidebar"></div>
<aside class="app-sidebar">
  <div class="app-sidebar__user" data-tour="sidebar-profile">
    <div class="app-sidebar__user-avatar-container">
        @if(Auth::user()->profileImageUrl())
        <img class="app-sidebar__user-avatar" src="{{ Auth::user()->profileImageUrl() }}" alt="{{ Auth::user()->name }}">
        @else
        <span class="app-sidebar__user-initial">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(Auth::user()->name, 0, 1)) }}</span>
        @endif
    </div>
    <div>
      <p class="app-sidebar__user-name">{{ Auth::user()->name }}</p>
      <p class="app-sidebar__user-designation">{{ Auth::user()->sidebarDesignation() }}</p>
    </div>
  </div>
  <ul class="app-menu">
    <li>
      <a class="app-menu__item {{ Request::is('home') || Request::is('/') ? 'active' : '' }}" href="{{ url('/home') }}" data-tour="menu-dashboard">
        <i class="app-menu__icon fa fa-dashboard"></i>
        <span class="app-menu__label">{{ __('menu.dashboard') }}</span>
      </a>
    </li>

    {{-- Stock --}}
    @php ob_start(); @endphp
    @if(business_retail_enabled())
      @can('view_inventory')
      <li><a class="treeview-item {{ Request::is('items') ? 'active' : '' }}" href="{{ route('items.index') }}" data-tour="menu-registration"><i class="icon fa fa-barcode"></i> {{ __('menu.items') }}</a></li>
      @if(business_has_main_store())
      <li><a class="treeview-item {{ Request::is('items/stock') && request('location', 'store') === 'store' ? 'active' : '' }}" href="{{ route('items.stock', ['location' => 'store']) }}"><i class="icon fa fa-archive"></i> {{ __('menu.store_stock') }}</a></li>
      <li><a class="treeview-item {{ Request::is('items/stock') && request('location') === 'selling' ? 'active' : '' }}" href="{{ route('items.stock', ['location' => 'selling']) }}"><i class="icon fa fa-shopping-basket"></i> {{ __('menu.selling_stock') }}</a></li>
      @else
      <li><a class="treeview-item {{ Request::is('items/stock') ? 'active' : '' }}" href="{{ route('items.stock') }}"><i class="icon fa fa-cubes"></i> {{ __('menu.item_stock') }}</a></li>
      @endif
      <li><a class="treeview-item {{ Request::is('categories*') ? 'active' : '' }}" href="{{ route('categories.index') }}"><i class="icon fa fa-list"></i> {{ __('menu.categories') }}</a></li>
      <li><a class="treeview-item {{ Request::is('packagings*') ? 'active' : '' }}" href="{{ route('packagings.index') }}"><i class="icon fa fa-archive"></i> {{ __('menu.packaging_units') }}</a></li>
      @endcan
      @canany(['view_inventory', 'view_price_list'])
      <li><a class="treeview-item {{ Request::is('price-list*') ? 'active' : '' }}" href="{{ route('price-list.index') }}"><i class="icon fa fa-tags"></i> {{ __('menu.price_list') }}</a></li>
      @endcanany
      @can('manage_suppliers')
      @can('view_inventory')
      <li><a class="treeview-item {{ Request::is('suppliers*') ? 'active' : '' }}" href="{{ route('suppliers.index') }}"><i class="icon fa fa-truck"></i> {{ __('menu.suppliers') }}</a></li>
      @endcan
      @endcan
      @can('receive_stock')
      <li><a class="treeview-item {{ Request::is('receivings*') ? 'active' : '' }}" href="{{ route('receivings.index') }}" data-tour="menu-receiving"><i class="icon fa fa-download"></i> {{ __('menu.stock_in') }}</a></li>
      @endcan
      @canany(['supply_to_branch', 'receive_branch_supply'])
      @if(business_has_main_store() && app(\App\Services\BranchTransferService::class)->businessHasBranches((int) auth()->user()->business_id))
      <li><a class="treeview-item {{ Request::is('branch-transfers*') ? 'active' : '' }}" href="{{ route('branch-transfers.index') }}"><i class="icon fa fa-exchange"></i> {{ __('menu.supply_to_branch') }}</a></li>
      @endif
      @endcanany
      @canany(['record_stock_loss', 'view_stock_history', 'open_shift', 'process_sales'])
      <li><a class="treeview-item {{ Request::is('stock-losses*') ? 'active' : '' }}" href="{{ route('stock-losses.index') }}" data-tour="menu-stock-losses"><i class="icon fa fa-minus-circle"></i> {{ __('menu.stock_losses') }}</a></li>
      @endcanany
    @endif
    @canany(['verify_stock_shortages', 'view_reports'])
    <li><a class="treeview-item {{ Request::is('shifts/stock-shortages*') ? 'active' : '' }}" href="{{ route('stock-shortages.index') }}" data-tour="menu-stock-shortages"><i class="icon fa fa-warning"></i> {{ __('menu.stock_shortages') }}</a></li>
    @endcanany
    @php $menuInventory = trim(ob_get_clean()); @endphp
    @if($menuInventory !== '')
    <li class="treeview {{ str_contains($menuInventory, 'treeview-item active') ? 'is-expanded has-active' : '' }}">
      <a class="app-menu__item" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-cubes"></i>
        <span class="app-menu__label">{{ __('menu.group_inventory') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">{!! $menuInventory !!}</ul>
    </li>
    @endif

    {{-- Sales --}}
    @php ob_start(); @endphp
    @canany(['process_sales', 'view_sales_history'])
    @if(business_retail_enabled())
    <li><a class="treeview-item {{ Request::is('sales') || Request::is('sales/*') ? 'active' : '' }}" href="{{ route('sales.index') }}" data-tour="menu-pos"><i class="icon fa fa-shopping-cart"></i> {{ __('menu.store_pos') }}</a></li>
    @endif
    @endcanany
    @can('collect_payments')
    @if(Auth::user()->isPaymentCashier() || Auth::user()->seesBusinessWideData())
    <li><a class="treeview-item {{ Request::is('cashier*') ? 'active' : '' }}" href="{{ route('cashier.queue') }}"><i class="icon fa fa-money"></i> {{ __('menu.payment_queue') }}</a></li>
    @endif
    @endcan
    @canany(['open_shift', 'process_sales', 'collect_payments', 'view_all_shifts'])
    <li><a class="treeview-item {{ Request::is('shifts') || (Request::is('shifts/*') && !Request::is('shifts/stock-shortages*')) ? 'active' : '' }}" href="{{ route('shifts.index') }}" data-tour="menu-shifts"><i class="icon fa fa-clock-o"></i> {{ __('menu.sales_shifts') }}</a></li>
    @endcanany
    @canany(['view_live_sales', 'view_reports', 'view_sales_history', 'process_sales'])
    @if(plan_feature('live_sales_pulse'))
    <li><a class="treeview-item {{ Request::is('live-sales*') ? 'active' : '' }}" href="{{ route('live-sales.index') }}" data-tour="menu-live-sales"><i class="icon fa fa-bolt"></i> {{ __('menu.live_sales_pulse') }}</a></li>
    @endif
    @endcanany
    @canany(['view_invoices', 'create_invoices', 'collect_invoice_payments', 'process_sales', 'view_sales_history'])
    @if(plan_feature('invoices'))
    <li><a class="treeview-item {{ Request::is('invoices*') ? 'active' : '' }}" href="{{ route('invoices.index') }}" data-tour="menu-invoices"><i class="icon fa fa-file-text-o"></i> {{ __('menu.invoices') }}</a></li>
    @endif
    @endcanany
    @canany(['manage_sales_targets', 'manage_business_settings'])
    @if(plan_feature('sales_targets'))
    <li><a class="treeview-item {{ Request::is('sales-targets*') ? 'active' : '' }}" href="{{ route('sales-targets.index') }}" data-tour="menu-sales-targets-nav"><i class="icon fa fa-bullseye"></i> {{ __('menu.sales_targets') }}</a></li>
    @endif
    @endcanany
    @php $menuSales = trim(ob_get_clean()); @endphp
    @if($menuSales !== '')
    <li class="treeview {{ str_contains($menuSales, 'treeview-item active') ? 'is-expanded has-active' : '' }}">
      <a class="app-menu__item" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-shopping-cart"></i>
        <span class="app-menu__label">{{ __('menu.group_sales') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">{!! $menuSales !!}</ul>
    </li>
    @endif

    {{-- Customers --}}
    @php ob_start(); @endphp
    @can('manage_customers')
    @if(plan_feature('customers'))
    <li><a class="treeview-item {{ Request::is('customers*') ? 'active' : '' }}" href="{{ route('customers.index') }}" data-tour="menu-customers"><i class="icon fa fa-address-book"></i> {{ __('menu.customers') }}</a></li>
    @endif
    @endcan
    @canany(['manage_debts', 'process_sales', 'collect_payments'])
    @if(plan_feature('debts'))
    <li><a class="treeview-item {{ Request::is('debts') || (Request::is('debts/*') && !Request::is('debts/history*')) ? 'active' : '' }}" href="{{ route('debts.index') }}" data-tour="menu-debts"><i class="icon fa fa-exclamation-circle"></i> {{ __('menu.debts_outstanding') }}</a></li>
    <li><a class="treeview-item {{ Request::is('debts/history*') ? 'active' : '' }}" href="{{ route('debts.history') }}"><i class="icon fa fa-history"></i> {{ __('menu.debts_history') }}</a></li>
    @endif
    @endcanany
    @canany(['manage_customer_communications', 'manage_customers'])
    @if(plan_feature('customer_communication'))
    <li><a class="treeview-item {{ Request::is('customer-communications*') ? 'active' : '' }}" href="{{ route('customer-communications.index') }}" data-tour="menu-customer-comms"><i class="icon fa fa-commenting"></i> {{ __('menu.customer_comms') }}</a></li>
    @endif
    @endcanany
    @php $menuCustomers = trim(ob_get_clean()); @endphp
    @if($menuCustomers !== '')
    <li class="treeview {{ str_contains($menuCustomers, 'treeview-item active') ? 'is-expanded has-active' : '' }}">
      <a class="app-menu__item" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-address-book"></i>
        <span class="app-menu__label">{{ __('menu.group_customers') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">{!! $menuCustomers !!}</ul>
    </li>
    @endif

    {{-- Cash --}}
    @php ob_start(); @endphp
    @canany(['submit_day_closing', 'verify_day_closing', 'process_sales'])
    @php
      $sidebarShift = null;
      if (Auth::user()->requiresOpenShift()) {
          $sidebarShift = \App\Models\Shift::latestClosedAwaitingHandover(Auth::id(), Auth::user()->business_id)
              ?? \App\Models\Shift::openForUser(Auth::id(), Auth::user()->business_id);
      }
    @endphp
    <li><a class="treeview-item {{ Request::is('day-closing') ? 'active' : '' }}" href="{{ $sidebarShift ? route('day-closing.index', ['shift' => $sidebarShift->id]) : route('day-closing.index') }}" data-tour="menu-day-closing"><i class="icon fa fa-balance-scale"></i> {{ __('menu.daily_reconciliation') }}</a></li>
    @can('manage_money_shorts')
    <li><a class="treeview-item {{ Request::is('money-shorts*') ? 'active' : '' }}" href="{{ route('money-shorts.index') }}" data-tour="menu-money-shorts"><i class="icon fa fa-money"></i> {{ __('menu.money_shorts') }}</a></li>
    @endcan
    @endcanany
    @can('manage_petty_cash')
    @if(plan_feature('petty_cash'))
    <li><a class="treeview-item {{ Request::is('petty-cash*') ? 'active' : '' }}" href="{{ route('petty-cash.index') }}" data-tour="menu-petty-cash"><i class="icon fa fa-credit-card"></i> {{ __('menu.petty_cash') }}</a></li>
    @endif
    @endcan
    @canany(['view_closing_history', 'view_reports', 'verify_day_closing'])
    <li><a class="treeview-item {{ Request::is('day-closing/history*') ? 'active' : '' }}" href="{{ route('day-closing.history') }}" data-tour="menu-closing-history"><i class="icon fa fa-file-text"></i> {{ __('menu.closing_history') }}</a></li>
    @endcanany
    @php $menuFinance = trim(ob_get_clean()); @endphp
    @if($menuFinance !== '')
    <li class="treeview {{ str_contains($menuFinance, 'treeview-item active') ? 'is-expanded has-active' : '' }}">
      <a class="app-menu__item" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-money"></i>
        <span class="app-menu__label">{{ __('menu.group_finance') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">{!! $menuFinance !!}</ul>
    </li>
    @endif

    {{-- Reports --}}
    @php ob_start(); @endphp
    @if(user_can_any_business_report() || auth()->user()?->can('verify_day_closing') || auth()->user()?->can('finalize_reports'))
    @if(plan_feature_any(['reports_daily', 'reports_expenses', 'reports_sales', 'reports_products', 'reports_debts', 'reports_profit', 'reports_circulation']))
    <li><a class="treeview-item {{ Request::is('reports*') ? 'active' : '' }}" href="{{ route('reports.index') }}" data-tour="menu-reports"><i class="icon fa fa-bar-chart"></i> {{ __('menu.reports') }}</a></li>
    @endif
    @endif
    @if(plan_feature('master_sheet') && user_can_master_sheet())
    <li><a class="treeview-item {{ Request::is('owner-reports*') ? 'active' : '' }}" href="{{ route('owner-reports.index') }}" data-tour="menu-master-sheet"><i class="icon fa fa-list-alt"></i> {{ __('menu.master_sheet') }}</a></li>
    @endif
    @can('view_audit_logs')
    <li><a class="treeview-item {{ Request::is('activity-log*') ? 'active' : '' }}" href="{{ route('business.activity-log') }}" data-tour="menu-activity-log"><i class="icon fa fa-history"></i> {{ __('menu.activity_log') }}</a></li>
    @endcan
    @php $menuReports = trim(ob_get_clean()); @endphp
    @if($menuReports !== '')
    <li class="treeview {{ str_contains($menuReports, 'treeview-item active') ? 'is-expanded has-active' : '' }}">
      <a class="app-menu__item" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-line-chart"></i>
        <span class="app-menu__label">{{ __('menu.group_reports') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">{!! $menuReports !!}</ul>
    </li>
    @endif

    {{-- Staff --}}
    @can('manage_staff')
    <li class="treeview {{ Request::is('employees*') || Request::is('roles*') ? 'is-expanded has-active' : '' }}">
      <a class="app-menu__item" href="#" data-toggle="treeview" data-tour="menu-staff">
        <i class="app-menu__icon fa fa-users"></i>
        <span class="app-menu__label">{{ __('menu.staff_management') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">
        <li><a class="treeview-item {{ Request::is('employees*') ? 'active' : '' }}" href="{{ route('employees.index') }}"><i class="icon fa fa-user"></i> {{ __('menu.employees') }}</a></li>
        <li><a class="treeview-item {{ Request::is('roles*') ? 'active' : '' }}" href="{{ route('roles.index') }}"><i class="icon fa fa-shield"></i> {{ __('menu.roles') }}</a></li>
      </ul>
    </li>
    @endcan

    {{-- Settings --}}
    @php ob_start(); @endphp
    @canany(['manage_business_settings', 'manage_payment_methods'])
    <li><a class="treeview-item {{ Request::is('settings*') ? 'active' : '' }}" href="{{ route('settings.index') }}" data-tour="menu-settings"><i class="icon fa fa-gears"></i> {{ __('menu.business_settings') }}</a></li>
    @endcanany
    @can('manage_branches')
    @if(plan_feature('branches') && business_has_main_store())
    <li><a class="treeview-item {{ Request::is('branches*') ? 'active' : '' }}" href="{{ route('branches.index') }}" data-tour="menu-branches"><i class="icon fa fa-building"></i> {{ __('menu.branches') }}</a></li>
    @endif
    @endcan
    @if(plan_feature('notes_reminders'))
    @can('manage_notes')
    <li><a class="treeview-item {{ Request::is('notes*') ? 'active' : '' }}" href="{{ route('notes.index') }}" data-tour="menu-notes"><i class="icon fa fa-sticky-note"></i> {{ __('menu.notes_reminders') }}</a></li>
    @endcan
    @endif
    @php $menuSettings = trim(ob_get_clean()); @endphp
    @if($menuSettings !== '')
    <li class="treeview {{ str_contains($menuSettings, 'treeview-item active') ? 'is-expanded has-active' : '' }}">
      <a class="app-menu__item" href="#" data-toggle="treeview">
        <i class="app-menu__icon fa fa-cogs"></i>
        <span class="app-menu__label">{{ __('menu.group_settings') }}</span>
        <i class="treeview-indicator fa fa-angle-right"></i>
      </a>
      <ul class="treeview-menu">{!! $menuSettings !!}</ul>
    </li>
    @endif
  </ul>
</aside>
