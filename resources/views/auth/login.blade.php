<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
  <head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicon')
    <meta name="description" content="{{ __('auth.seo.login_description') }}">
    <meta name="robots" content="noindex,nofollow">
    <link rel="canonical" href="{{ route('login') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('panel-assets/css/main.css') }}">
    <link rel="stylesheet" type="text/css" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <title>{{ __('auth.login_title') }} - {{ $platformSettings['platform_name'] ?? 'Hardware' }}</title>
    <style>
      :root {
        --login-accent: #1565C0;
        --login-accent-hover: #0D47A1;
      }
      body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        margin: 0;
        min-height: 100vh;
      }
      .material-half-bg .cover {
        background-image: linear-gradient(rgba(0, 0, 0, 0.28), rgba(0, 0, 0, 0.38)),
          url('{{ asset('panel-assets/img/hardware-login-bg.jpg') }}?v=2');
        background-color: #111;
        background-size: cover;
        background-position: center center;
        background-repeat: no-repeat;
        height: 100vh;
        width: 100%;
      }
      .login-content {
        position: relative;
        z-index: 1;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-height: 100vh;
        padding: 24px 16px;
      }
      .login-content .logo {
        display: none !important;
      }
      .login-content .login-box {
        position: relative !important;
        width: 100%;
        max-width: 400px;
        min-width: 0 !important;
        min-height: 0 !important;
        height: auto !important;
        background: #fff !important;
        border-radius: 4px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.35) !important;
        overflow: visible !important;
        perspective: none !important;
      }
      .login-content .login-box .login-form {
        position: relative !important;
        top: auto !important;
        right: auto !important;
        bottom: auto !important;
        left: auto !important;
        padding: 36px 32px 32px !important;
        transform: none !important;
        opacity: 1 !important;
        backface-visibility: visible !important;
      }
      .login-content .login-box .login-head {
        margin: 0 0 22px !important;
        padding-bottom: 16px !important;
        border-bottom: 1px solid #ddd !important;
        color: #555 !important;
        font-size: 22px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-align: center;
      }
      .login-content .login-box .login-head .fa {
        margin-right: 6px;
        color: #666;
      }
      .login-form .form-group {
        margin-bottom: 18px;
      }
      .login-content .login-box label,
      .login-form .control-label {
        display: block;
        margin-bottom: 6px;
        color: #666 !important;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.4px;
      }
      .login-form .form-control {
        height: 42px;
        border: 1px solid #ced4da;
        border-radius: 4px;
        box-shadow: none;
        font-size: 14px;
        background: #fff;
      }
      .login-form .form-control:focus {
        border-color: var(--login-accent);
        box-shadow: 0 0 0 0.15rem rgba(21, 101, 192, 0.15);
      }
      .password-toggle-wrap {
        display: flex;
        align-items: stretch;
      }
      .password-toggle-wrap .form-control {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
      }
      .password-toggle-btn {
        flex: 0 0 42px;
        width: 42px;
        border: 1px solid #ced4da;
        border-left: 0;
        border-radius: 0 4px 4px 0;
        background: #fff;
        color: #6c757d;
        padding: 0;
        cursor: pointer;
      }
      .password-toggle-btn:hover,
      .password-toggle-btn:focus {
        color: var(--login-accent);
        outline: none;
      }
      .login-form .label-text {
        color: #666;
        font-size: 14px;
        font-weight: 600;
      }
      .login-form .btn-primary {
        height: 44px;
        background-color: var(--login-accent) !important;
        border-color: var(--login-accent) !important;
        font-weight: 700;
        letter-spacing: 0.6px;
        border-radius: 4px;
      }
      .login-form .btn-primary:hover,
      .login-form .btn-primary:focus {
        background-color: var(--login-accent-hover) !important;
        border-color: var(--login-accent-hover) !important;
      }
      .login-form .alert {
        font-size: 13px;
        margin-bottom: 16px;
      }
    </style>
  </head>
  <body>
    <section class="material-half-bg">
      <div class="cover"></div>
    </section>
    <section class="login-content">
      <div class="logo"><h1>{{ $platformSettings['platform_name'] ?? 'Hardware' }}</h1></div>
      <div class="login-box">
        <form class="login-form" action="{{ route('login') }}" method="POST">
          @csrf
          <h3 class="login-head"><i class="fa fa-lg fa-fw fa-user"></i>{{ strtoupper(__('auth.sign_in')) }}</h3>

          @if($errors->any())
            <div class="alert alert-danger mb-3">
              @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
              @endforeach
            </div>
          @endif

          @if(session('info'))
            <div class="alert alert-info mb-3">{{ session('info') }}</div>
          @endif

          <div class="form-group">
            <label class="control-label" for="loginEmail">{{ strtoupper(__('auth.username')) }}</label>
            <input
              class="form-control"
              type="email"
              name="email"
              id="loginEmail"
              placeholder="{{ __('auth.email') }}"
              value="{{ old('email') }}"
              required
              autofocus
              autocomplete="username"
            >
          </div>

          <div class="form-group">
            <label class="control-label" for="loginPassword">{{ strtoupper(__('auth.password')) }}</label>
            <div class="password-toggle-wrap">
              <input
                class="form-control"
                type="password"
                name="password"
                id="loginPassword"
                placeholder="{{ __('auth.password') }}"
                required
                autocomplete="current-password"
              >
              <button type="button" class="password-toggle-btn" id="passwordToggle" aria-label="{{ __('auth.show_password') }}">
                <i class="fa fa-eye fa-lg" id="passwordToggleIcon"></i>
              </button>
            </div>
          </div>

          <div class="form-group">
            <div class="utility">
              <div class="animated-checkbox">
                <label>
                  <input type="checkbox" name="remember">
                  <span class="label-text">{{ __('auth.stay_signed_in') }}</span>
                </label>
              </div>
            </div>
          </div>

          <div class="form-group btn-container mb-0">
            <button type="submit" class="btn btn-primary btn-block" id="loginSubmitBtn">
              <i class="fa fa-sign-in fa-lg fa-fw"></i>{{ strtoupper(__('auth.sign_in')) }}
            </button>
          </div>
        </form>
      </div>
    </section>

    <script src="{{ asset('panel-assets/js/jquery-3.2.1.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/popper.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/main.js') }}"></script>
    <script>
      $('.login-form').on('submit', function () {
        var $btn = $('#loginSubmitBtn');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin fa-lg fa-fw"></i> {{ __('auth.signing_in') }}');
      });

      $('#passwordToggle').on('click', function () {
        var input = $('#loginPassword');
        var icon = $('#passwordToggleIcon');
        var isHidden = input.attr('type') === 'password';
        input.attr('type', isHidden ? 'text' : 'password');
        icon.toggleClass('fa-eye fa-eye-slash');
        $(this).attr('aria-label', isHidden ? @json(__('auth.hide_password')) : @json(__('auth.show_password')));
      });
    </script>
  </body>
</html>
