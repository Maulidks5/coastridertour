<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta data-inertia="description" name="description" content="{{ $pageDescription ?? 'Coast Rider Tour Company Limited — simple, memorable Zanzibar tours planned by a local team.' }}">
        <meta name="theme-color" content="#082754">
        <meta name="robots" content="{{ request()->is('admin*') ? 'noindex,nofollow' : 'index,follow' }}">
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
