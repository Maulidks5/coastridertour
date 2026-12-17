<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @if (config('services.google_analytics.measurement_id'))
            <meta name="google-analytics-measurement-id" content="{{ config('services.google_analytics.measurement_id') }}">
        @endif
        <meta data-inertia="description" name="description" content="{{ $pageDescription ?? 'Coast Rider Tour Company Limited — simple, memorable Zanzibar tours planned by a local team.' }}">
        <meta name="theme-color" content="#082754">
        <meta data-inertia="robots" name="robots" content="{{ $robots ?? (request()->is('admin*') || request()->routeIs('tours.request', 'safaris.request', 'bookings.success') ? 'noindex,nofollow' : 'index,follow') }}">
        <link rel="canonical" href="{{ url()->current() }}">
        <link rel="icon" type="image/png" href="/brand/coast-rider-favicon.png">

        <title inertia>{{ $pageTitle ?? 'Coast Rider Tour Company Limited' }}</title>

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
