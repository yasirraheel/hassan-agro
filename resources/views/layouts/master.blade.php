<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <link rel="stylesheet" href="/css/master.css">
    <link rel="icon" href="{{ asset('images/' . ($app_settings->favicon ?? 'favicon.svg')) }}">
    <title>{{ $app_settings->app_name ?? 'Hassan Agro Chemicals | POS & Inventory' }}</title>

    <script>
      // Immediate theme initialization to prevent flash of unstyled theme
      (function() {
        try {
          var isDark = localStorage.getItem('theme_dark') === 'true';
          if (isDark) {
            document.documentElement.classList.add('dark-theme');
            if (document.body) {
              document.body.classList.add('dark-theme');
            }
          }
        } catch(e) {}
      })();
    </script>
  </head>

  <body class="text-left">
    <noscript>
      <strong>
        We're sorry but Stocky doesn't work properly without JavaScript
        enabled. Please enable it to continue.</strong
      >
    </noscript>

    <!-- built files will be auto injected -->
    <div class="loading_wrap" id="loading_wrap">
      <div class="loader_logo">
      <img src="{{ asset('images/' . ($app_settings->logo ?? 'logo.svg')) }}" class="" alt="logo" />

      </div>

      <div class="loading"></div>
    </div>
    <div id="app">
      <script src="/assets_setup/js/qrcode.js"></script>

    </div>

    <script>
      // Robust Dark Mode Persistence System
      (function() {
        function getStoredDark() {
          try {
            return localStorage.getItem('theme_dark') === 'true';
          } catch(e) {
            return false;
          }
        }

        function setStoredDark(isDark) {
          try {
            localStorage.setItem('theme_dark', isDark ? 'true' : 'false');
          } catch(e) {}
        }

        function enforceTheme() {
          var isDark = getStoredDark();
          if (isDark) {
            if (!document.documentElement.classList.contains('dark-theme')) {
              document.documentElement.classList.add('dark-theme');
            }
            if (document.body && !document.body.classList.contains('dark-theme')) {
              document.body.classList.add('dark-theme');
            }
          } else {
            if (document.documentElement.classList.contains('dark-theme')) {
              document.documentElement.classList.remove('dark-theme');
            }
            if (document.body && document.body.classList.contains('dark-theme')) {
              document.body.classList.remove('dark-theme');
            }
          }
        }

        // Apply immediately
        enforceTheme();

        // Handle user clicking the toggle button in TopNav (sun/moon) or Customizer switch
        document.addEventListener('click', function(e) {
          var target = e.target;
          var btn = target.closest('.nav-icon-btn, [title="Dark Mode"], [title="Light Mode"], .customizer .switch, .customizer .slider, .customizer input[type="checkbox"]');
          if (btn) {
            setTimeout(function() {
              var nowDark = !getStoredDark();
              var chk = document.querySelector('.customizer input[type="checkbox"]');
              if (chk && (target === chk || target.closest('.switch') || target.closest('.slider'))) {
                nowDark = chk.checked;
              }
              setStoredDark(nowDark);
              enforceTheme();
            }, 100);
          }
        }, true);

        // Keep enforcing theme continuously so Vue rendering / route changes cannot strip it
        setInterval(enforceTheme, 150);

        window.addEventListener('load', enforceTheme);
        document.addEventListener('DOMContentLoaded', enforceTheme);
      })();
    </script>

    <script src="/js/main.min.js?v=5.5&v={{ time() }}"></script>

  </body>
</html>
