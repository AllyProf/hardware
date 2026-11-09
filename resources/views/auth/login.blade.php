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
    <!-- Main CSS-->
    <link rel="stylesheet" type="text/css" href="{{ asset('panel-assets/css/main.css') }}">
    <!-- Font-icon css-->
    <link rel="stylesheet" type="text/css" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <title>{{ __('auth.login_title') }} - {{ $platformSettings['platform_name'] ?? 'SpareParts POS' }}</title>
    <style>
      body, .login-content .logo h1, .login-box .login-head {
        font-family: 'Century Gothic', 'Segoe UI', sans-serif !important;
      }
      .material-half-bg .cover {
        background-image: linear-gradient(rgba(0, 0, 0, 0.35), rgba(0, 0, 0, 0.35)),
          url('{{ asset('panel-assets/img/mauzo-pos-bg.png') }}');
        background-color: #000;
        background-size: cover;
        background-position: center center;
        background-repeat: no-repeat;
        height: 100vh;
        width: 100%;
      }
      .login-content {
        position: relative;
        z-index: 1;
      }
      .login-content .logo h1 {
        font-weight: 900;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: #fff;
      }
      .login-box .login-head {
        color: #940000 !important;
      }
      .btn-primary {
        background-color: #940000 !important;
        border-color: #940000 !important;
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
        line-height: 1;
      }
      .password-toggle-btn:hover,
      .password-toggle-btn:focus {
        color: #940000;
        background: #f8f9fa;
        outline: none;
      }
      .login-language-switcher {
        position: fixed;
        top: 16px;
        right: 16px;
        z-index: 10;
        display: flex;
        gap: 8px;
      }
      .login-content .login-box {
        min-width: 420px;
        min-height: 520px;
        overflow: visible;
      }
      @media (max-width: 439px) {
        .login-content .login-box { min-width: 100%; }
      }
      .cf-turnstile-wrap {
        display: flex;
        justify-content: center;
        margin: 8px 0 14px;
        min-height: 70px;
        overflow: hidden;
      }
      .email-suggest { position: relative; }
      .email-suggest__list {
        position: absolute; top: 100%; left: 0; right: 0; z-index: 30; margin: 2px 0 0; padding: 4px 0;
        list-style: none; background: #fff; border: 1px solid #ced4da; border-radius: 4px;
        box-shadow: 0 6px 16px rgba(0,0,0,.12); max-height: 180px; overflow-y: auto;
      }
      .email-suggest__list li { padding: 7px 12px; font-size: 13px; cursor: pointer; }
      .email-suggest__list li strong { color: #940000; }
      .email-suggest__list li.is-active, .email-suggest__list li:hover { background: #f5eaea; }
    </style>
  </head>
  <body>
    @include('partials.language-switcher-login')
    <section class="material-half-bg">
      <div class="cover"></div>
    </section>
    <section class="login-content">
      <div class="logo">
        <h1>{{ $platformSettings['platform_name'] ?? 'SpareParts' }}</h1>
      </div>
      <div class="login-box">
        <form class="login-form" action="{{ route('login') }}" method="POST">
          @csrf
          <h3 class="login-head"><i class="fa fa-lg fa-fw fa-user"></i>{{ strtoupper(__('auth.sign_in')) }}</h3>
          
          @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
          @endif

          @if(session('info'))
            <div class="alert alert-info">{{ session('info') }}</div>
          @endif

          <div class="form-group">
            <label class="control-label">{{ strtoupper(__('auth.email')) }}</label>
            <div class="email-suggest">
              <input class="form-control" type="email" name="email" id="loginEmail" placeholder="{{ __('auth.email_placeholder') }}" value="{{ old('email') }}" required autofocus autocomplete="off" aria-autocomplete="list">
              <ul class="email-suggest__list d-none" id="loginEmailSuggestList" role="listbox"></ul>
            </div>
          </div>
          <div class="form-group">
            <label class="control-label">{{ strtoupper(__('auth.password')) }}</label>
            <div class="password-toggle-wrap">
              <input class="form-control" type="password" name="password" id="loginPassword" placeholder="{{ __('auth.password_placeholder') }}" required>
              <button type="button" class="password-toggle-btn" id="passwordToggle" aria-label="{{ __('auth.show_password') }}">
                <i class="fa fa-eye fa-lg" id="passwordToggleIcon"></i>
              </button>
            </div>
          </div>
          <div class="form-group">
            <div class="utility">
              <div class="animated-checkbox">
                <label>
                  <input type="checkbox" name="remember"><span class="label-text">{{ __('auth.remember_me') }}</span>
                </label>
              </div>
            </div>
          </div>
          <div class="form-group cf-turnstile-wrap">
            <div
              class="cf-turnstile"
              data-sitekey="{{ config('services.turnstile.site_key') }}"
              data-action="login"
              data-theme="light"
              data-appearance="always"
              data-size="normal"
            ></div>
          </div>
          <div class="form-group btn-container">
            <button type="submit" class="btn btn-primary btn-block" id="loginSubmitBtn"><i class="fa fa-sign-in fa-lg fa-fw"></i>{{ strtoupper(__('auth.sign_in')) }}</button>
          </div>

        </form>
      </div>
    </section>
    <!-- Essential javascripts for application to work-->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <script src="{{ asset('panel-assets/js/jquery-3.2.1.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/popper.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('panel-assets/js/main.js') }}"></script>
    <script type="text/javascript">
      $('.login-form').on('submit', function() {
        var $btn = $('#loginSubmitBtn');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin fa-lg fa-fw"></i> {{ __('auth.signing_in') }}');
      });

      $('#passwordToggle').on('click', function() {
        var input = $('#loginPassword');
        var icon = $('#passwordToggleIcon');
        var isHidden = input.attr('type') === 'password';

        input.attr('type', isHidden ? 'text' : 'password');
        icon.toggleClass('fa-eye fa-eye-slash');
        $(this).attr('aria-label', isHidden ? @json(__('auth.hide_password')) : @json(__('auth.show_password')));
      });

      (function () {
        var input = document.getElementById('loginEmail');
        var list = document.getElementById('loginEmailSuggestList');
        if (!input || !list) return;

        var DOMAINS = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'icloud.com', 'live.com', 'ymail.com', 'protonmail.com'];
        var active = -1;

        function esc(s) {
          return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
          });
        }

        function hide() { list.classList.add('d-none'); list.innerHTML = ''; active = -1; }

        function pick(value) {
          input.value = value;
          hide();
          input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function show() {
          var value = input.value.trim();
          var at = value.indexOf('@');
          if (!value || /\s/.test(value) || (at === -1 && value.length < 2) || value.indexOf('@') !== value.lastIndexOf('@')) { hide(); return; }

          var user = at === -1 ? value : value.slice(0, at);
          var typed = at === -1 ? '' : value.slice(at + 1).toLowerCase();
          if (!user) { hide(); return; }

          var matches = DOMAINS.filter(function (d) { return d.indexOf(typed) === 0 && d !== typed; }).slice(0, 6);
          if (!matches.length) { hide(); return; }

          list.innerHTML = matches.map(function (d) {
            var full = user + '@' + d;
            return '<li role="option" data-value="' + esc(full) + '">' + esc(user) + '@<strong>' + esc(d) + '</strong></li>';
          }).join('');
          list.classList.remove('d-none');
          active = -1;
        }

        input.addEventListener('input', show);
        input.addEventListener('focus', show);
        input.addEventListener('blur', function () { setTimeout(hide, 150); });

        input.addEventListener('keydown', function (e) {
          var items = list.querySelectorAll('li');
          if (list.classList.contains('d-none') || !items.length) return;
          if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            active = e.key === 'ArrowDown' ? (active + 1) % items.length : (active - 1 + items.length) % items.length;
            items.forEach(function (li, i) { li.classList.toggle('is-active', i === active); });
          } else if (e.key === 'Enter' || e.key === 'Tab') {
            if (active >= 0 || (e.key === 'Tab' && input.value.indexOf('@') !== -1)) {
              e.preventDefault();
              pick(items[active >= 0 ? active : 0].getAttribute('data-value'));
            }
          } else if (e.key === 'Escape') {
            hide();
          }
        });

        list.addEventListener('mousedown', function (e) {
          var li = e.target.closest('li');
          if (li) { e.preventDefault(); pick(li.getAttribute('data-value')); }
        });
      })();
    </script>
  </body>
</html>
