@php
    $schoolFavicon = Qs::getSchoolFaviconUrl();
    $schoolThemeColor = Qs::getSchoolThemeColor();
@endphp
<link rel="icon" type="image/x-icon" href="{{ $schoolFavicon }}">
<link rel="shortcut icon" href="{{ $schoolFavicon }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ $schoolFavicon }}">
<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="{{ $schoolThemeColor ?: '#10223D' }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="LUMORA SMS">
<style>
    :root {
        --school-brand-color: {{ $schoolThemeColor }};
    }
</style>

{{--<!-- Global stylesheets -->--}}
    <link href="https://fonts.googleapis.com/css?family=Roboto:400,300,100,500,700,900" rel="stylesheet" type="text/css">
    <link href="{{ asset('global_assets/css/icons/icomoon/styles.css') }}" rel="stylesheet" type="text/css">
    <link href=" {{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css">
    <link href=" {{ asset('assets/css/bootstrap_limitless.min.css') }}" rel="stylesheet" type="text/css">
    <link href=" {{ asset('assets/css/layout.min.css') }}" rel="stylesheet" type="text/css">
    <link href=" {{ asset('assets/css/components.min.css') }}" rel="stylesheet" type="text/css">
    <link href=" {{ asset('assets/css/colors.min.css') }}" rel="stylesheet" type="text/css">
    <!-- /global stylesheets -->

{{--DatePickers--}}
<link rel="stylesheet" href="{{ asset('assets/css/bootstrap-datepicker.min.css') }}" type="text/css">

{{-- Custom App CSS--}}
<link href="{{ asset('assets/css/qs.css') }}" rel="stylesheet" type="text/css">
<link href="{{ asset('assets/css/lumora-theme.css') }}?v={{ filemtime(public_path('assets/css/lumora-theme.css')) }}" rel="stylesheet" type="text/css">

{{--   Core JS files --}}
    <script src="{{ asset('global_assets/js/main/jquery.min.js') }} "></script>
    <script src="{{ asset('global_assets/js/main/bootstrap.bundle.min.js') }} "></script>
    <script src="{{ asset('global_assets/js/plugins/loaders/blockui.min.js') }} "></script>
