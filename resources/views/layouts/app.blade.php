<!doctype html>
<html lang="id" data-lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>@yield('title')</title>
<meta name="description" content="@yield('description')">
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>window.SL_BOOT = @json(\App\Support\SlBoot::build($etape ?? null));</script>
<link rel="stylesheet" href="{{ asset('css/shared.css') }}">
@stack('head')
</head>
<body @yield('body_attrs')>
@yield('content')
<script src="{{ asset('js/api.js') }}"></script>
<script src="{{ asset('js/shared.js') }}"></script>
<script src="{{ asset('js/ui.js') }}"></script>
@stack('scripts')
</body>
</html>
