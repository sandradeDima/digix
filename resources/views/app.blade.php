<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{'Digixpoker'}}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- admin css-->
     
        <link rel="stylesheet" href="{{ asset('css/fontawesome.css') }}">
        <!-- Sweet Alert -->
        <link type="text/css" href="/admin-dashboard/vendor/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">

        <!-- Notyf -->
        <link type="text/css" href="/admin-dashboard/vendor/notyf/notyf.min.css" rel="stylesheet">

        <!-- Volt CSS -->
        <link type="text/css" href="/admin-dashboard/css/volt.css" rel="stylesheet">



        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead

        <!-- jquery add -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js" ></script>
        <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <!-- Core -->
        <script src="/admin-dashboard/vendor/@popperjs/core/dist/umd/popper.min.js"></script>
        <script src="/admin-dashboard/vendor/bootstrap/dist/js/bootstrap.min.js"></script>

        <!-- Vendor JS -->
        <script src="/admin-dashboard/vendor/onscreen/dist/on-screen.umd.min.js"></script>

        <!-- Smooth scroll -->
        <script src="/admin-dashboard/vendor/smooth-scroll/dist/smooth-scroll.polyfills.min.js"></script>

        <!-- Charts -->
        <script src="/admin-dashboard/vendor/chartist/dist/chartist.min.js"></script>
        <script src="/admin-dashboard/vendor/chartist-plugin-tooltips/dist/chartist-plugin-tooltip.min.js"></script>

        <!-- Datepicker -->
        <script src="/admin-dashboard/vendor/vanillajs-datepicker/dist/js/datepicker.min.js"></script>

        <!-- Sweet Alerts 2 -->
        <script src="/admin-dashboard/vendor/sweetalert2/dist/sweetalert2.all.min.js"></script>

        <!-- Moment JS -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.27.0/moment.min.js"></script>

        <!-- Vanilla JS Datepicker -->
        <script src="/admin-dashboard/vendor/vanillajs-datepicker/dist/js/datepicker.min.js"></script>

        <!-- Notyf -->
        <script src="/admin-dashboard/vendor/notyf/notyf.min.js"></script>

        <!-- Simplebar -->
        <script src="/admin-dashboard/vendor/simplebar/dist/simplebar.min.js"></script>

        <!-- Github buttons -->
        <script async defer src="https://buttons.github.io/buttons.js"></script>

        <!-- Volt JS -->
        <script src="/admin-dashboard/assets/js/volt.js"></script>
        <script>
  (function(d,t) {
    var BASE_URL="https://digix-chatwoot.qvbn52.easypanel.host";
    var g=d.createElement(t),s=d.getElementsByTagName(t)[0];
    g.src=BASE_URL+"/packs/js/sdk.js";
    g.defer = true;
    g.async = true;
    s.parentNode.insertBefore(g,s);
    g.onload=function(){
      window.chatwootSDK.run({
        websiteToken: 'CPYpxG266YGzbCqU1shDuqJG',
        baseUrl: BASE_URL
      })
    }
  })(document,"script");
</script>

        
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
