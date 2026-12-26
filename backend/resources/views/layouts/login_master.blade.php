<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ Qs::getSystemName() ?? config('app.name', 'LUMORA CLUSTER ACADEMY') }} — School Management Portal</title>

    @include('partials.login.inc_top')
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then(function(regs) {
                for (var r of regs) { r.unregister(); }
            });
            if (window.caches) {
                caches.keys().then(function(names) {
                    for (var n of names) { caches.delete(n); }
                });
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Great+Vibes&family=Cinzel:wght@600;700;800;900&family=Manrope:wght@300;400;500;600;700;800&family=Outfit:wght@500;600;700;800;900&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600;1,700&family=Syne:wght@700;800&display=swap"
        rel="stylesheet">
</head>

<body
    style="margin: 0; padding: 0; background-color: #FAF5EE; font-family: 'Manrope', -apple-system, sans-serif; overflow-x: hidden;">

    @yield('content')

</body>

</html>
