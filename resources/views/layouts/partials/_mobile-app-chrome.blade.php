@auth
<style>
  @media (max-width: 991.98px) {
    .app-title .app-breadcrumb.breadcrumb {
      display: none !important;
    }
    .app-content {
      padding-bottom: calc(78px + env(safe-area-inset-bottom, 0px)) !important;
    }
    .support-fab {
      bottom: calc(78px + env(safe-area-inset-bottom, 0px)) !important;
    }
    body.modal-open .app-bottom-nav,
    body.modal-open .support-fab {
      display: none !important;
    }
    .app-bottom-nav {
      display: flex;
      position: fixed;
      left: 0;
      right: 0;
      bottom: 0;
      z-index: 1040;
      height: calc(58px + env(safe-area-inset-bottom, 0px));
      padding: 4px 6px calc(4px + env(safe-area-inset-bottom, 0px));
      background: #fff;
      border-top: 1px solid #e6e6e6;
      box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.06);
      align-items: stretch;
      justify-content: space-around;
    }
    .app-bottom-nav__item {
      flex: 1 1 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 2px;
      min-width: 0;
      color: #6c757d;
      text-decoration: none !important;
      font-size: 10px;
      font-weight: 600;
      line-height: 1.1;
      background: none;
      border: 0;
      padding: 0;
    }
    .app-bottom-nav__item i {
      font-size: 18px;
      line-height: 1;
    }
    .app-bottom-nav__item.is-active,
    .app-bottom-nav__item.is-active i {
      color: #1565C0;
    }
    .app-bottom-nav__item.is-sell {
      color: #1565C0;
    }
    .app-bottom-nav__item.is-sell .app-bottom-nav__sell {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      background: #1565C0;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-top: -18px;
      box-shadow: 0 6px 14px rgba(21, 101, 192, 0.35);
    }
    .app-bottom-nav__item.is-sell .app-bottom-nav__sell i {
      color: #fff;
      font-size: 18px;
    }
    .app-bottom-sheet {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 2000;
    }
    .app-bottom-sheet.is-open {
      display: block;
    }
    .app-bottom-sheet__backdrop {
      position: absolute;
      inset: 0;
      background: rgba(16, 22, 26, 0.45);
    }
    .app-bottom-sheet__panel {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      max-height: min(78vh, 560px);
      background: #fff;
      border-radius: 16px 16px 0 0;
      padding: 8px 0 calc(12px + env(safe-area-inset-bottom, 0px));
      overflow: auto;
      box-shadow: 0 -12px 40px rgba(0, 0, 0, 0.18);
    }
    .app-bottom-sheet__handle {
      width: 36px;
      height: 4px;
      border-radius: 99px;
      background: #d0d4d9;
      margin: 6px auto 10px;
    }
    .app-bottom-sheet__title {
      font-size: 15px;
      font-weight: 700;
      padding: 0 18px 8px;
    }
    .app-bottom-sheet__option {
      display: flex;
      width: 100%;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      border: 0;
      background: none;
      text-align: left;
      padding: 13px 18px;
      font-size: 15px;
      color: #212529;
      text-decoration: none !important;
    }
    .app-bottom-sheet__option.is-active {
      color: #1565C0;
      font-weight: 700;
      background: #f3f8ff;
    }
    .app-bottom-sheet__option i.fa-check {
      color: #1565C0;
      visibility: hidden;
    }
    .app-bottom-sheet__option.is-active i.fa-check {
      visibility: visible;
    }
    html.theme-dark .app-bottom-nav,
    html.theme-dark .app-bottom-sheet__panel {
      background: #1b2124;
      border-color: #2a3236;
      color: #e9ecef;
    }
    html.theme-dark .app-bottom-nav__item {
      color: #8b9498;
    }
    html.theme-dark .app-bottom-sheet__option {
      color: #e9ecef;
    }
  }
  @media (min-width: 992px) {
    .app-bottom-nav,
    .app-bottom-sheet {
      display: none !important;
    }
  }
</style>

<nav class="app-bottom-nav" aria-label="Mobile navigation">
  <a class="app-bottom-nav__item {{ Request::is('home') || Request::is('/') ? 'is-active' : '' }}" href="{{ url('/home') }}">
    <i class="fa fa-home"></i>
    <span>Home</span>
  </a>
  @can('view_inventory')
  @if(business_retail_enabled())
  <a class="app-bottom-nav__item {{ Request::is('items/stock*') ? 'is-active' : '' }}" href="{{ route('items.stock') }}">
    <i class="fa fa-cubes"></i>
    <span>Stock</span>
  </a>
  @endif
  @endcan
  @canany(['process_sales', 'view_sales_history'])
  @if(business_retail_enabled())
  <a class="app-bottom-nav__item is-sell {{ Request::is('sales/create') ? 'is-active' : '' }}" href="{{ route('sales.create') }}">
    <span class="app-bottom-nav__sell"><i class="fa fa-plus"></i></span>
    <span>Sell</span>
  </a>
  @endif
  @endcanany
  @can('view_inventory')
  @if(business_retail_enabled())
  <a class="app-bottom-nav__item {{ Request::is('items') || Request::is('items/create') || Request::is('items/*/edit') || Request::is('items/*') && ! Request::is('items/stock*') && ! Request::is('items/barcodes*') ? 'is-active' : '' }}" href="{{ route('items.index') }}">
    <i class="fa fa-th-list"></i>
    <span>Items</span>
  </a>
  @endif
  @endcan
  <button type="button" class="app-bottom-nav__item" data-toggle="sidebar" aria-label="More">
    <i class="fa fa-bars"></i>
    <span>More</span>
  </button>
</nav>

<script>
(function () {
  window.openBottomSheet = function (id) {
    var sheet = document.getElementById(id);
    if (!sheet) return;
    sheet.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  };
  window.closeBottomSheet = function (id) {
    var sheet = id ? document.getElementById(id) : null;
    if (sheet) {
      sheet.classList.remove('is-open');
    } else {
      document.querySelectorAll('.app-bottom-sheet.is-open').forEach(function (el) {
        el.classList.remove('is-open');
      });
    }
    if (!document.querySelector('.app-bottom-sheet.is-open')) {
      document.body.style.overflow = '';
    }
  };
  document.addEventListener('click', function (e) {
    var openBtn = e.target.closest('[data-open-sheet]');
    if (openBtn) {
      window.openBottomSheet(openBtn.getAttribute('data-open-sheet'));
      return;
    }
    var closeBtn = e.target.closest('[data-close-sheet]');
    if (closeBtn) {
      window.closeBottomSheet(closeBtn.getAttribute('data-close-sheet'));
    }
    if (e.target.classList && e.target.classList.contains('app-bottom-sheet__backdrop')) {
      window.closeBottomSheet(e.target.closest('.app-bottom-sheet').id);
    }
  });
})();
</script>
@endauth
