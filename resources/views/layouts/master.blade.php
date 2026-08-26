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
      // Dark Mode & Layout Persistence Sync
      (function() {
        function syncTheme() {
          try {
            var isDark = localStorage.getItem('theme_dark') === 'true';
            if (isDark) {
              document.body.classList.add('dark-theme');
              document.documentElement.classList.add('dark-theme');
            } else {
              document.body.classList.remove('dark-theme');
              document.documentElement.classList.remove('dark-theme');
            }
          } catch(e) {}
        }

        // Apply immediately
        syncTheme();

        // Listen for Customizer changes (checkbox / switch)
        document.addEventListener('change', function(e) {
          var switchParent = e.target.closest('.customizer');
          if (switchParent) {
            setTimeout(function() {
              var isDark = document.body.classList.contains('dark-theme') || (e.target.checked && e.target.closest('.switch'));
              localStorage.setItem('theme_dark', isDark ? 'true' : 'false');
              syncTheme();
            }, 50);
          }
        }, true);

        // Click handler for theme toggle (Customizer & TopNav Sun/Moon button)
        document.addEventListener('click', function(e) {
          var btn = e.target.closest('.customizer .switch, .customizer .slider, .customizer input[type="checkbox"], .nav-icon-btn, [title="Dark Mode"], [title="Light Mode"]');
          if (btn) {
            setTimeout(function() {
              var isDark = document.body.classList.contains('dark-theme');
              localStorage.setItem('theme_dark', isDark ? 'true' : 'false');
              syncTheme();
            }, 60);
          }
        }, true);

        // MutationObserver to watch body class changes and persist them
        if (typeof MutationObserver !== 'undefined') {
          var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(m) {
              if (m.attributeName === 'class') {
                var isDark = document.body.classList.contains('dark-theme');
                localStorage.setItem('theme_dark', isDark ? 'true' : 'false');
                if (isDark) {
                  document.documentElement.classList.add('dark-theme');
                } else {
                  document.documentElement.classList.remove('dark-theme');
                }
              }
            });
          });
          observer.observe(document.body, { attributes: true, attributeFilter: ['class'] });
        }

        window.addEventListener('load', syncTheme);
        document.addEventListener('DOMContentLoaded', syncTheme);
      })();
    </script>

    <script src="/js/main.min.js?v=5.5&v={{ time() }}"></script>

  </body>
</html>
