<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'FC — Family Care') }}</title>

        @if (! empty($ogMeta))
            <meta property="og:type" content="website">
            <meta property="og:title" content="{{ $ogMeta['title'] }}">
            <meta property="og:description" content="{{ $ogMeta['description'] }}">
            <meta property="og:image" content="{{ $ogMeta['image'] }}">
            <meta property="og:url" content="{{ $ogMeta['url'] }}">
        @endif

        <link rel="icon" type="image/png" href="/img/logoHM.png">
        <link rel="apple-touch-icon" href="/img/logoHM.png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=jetbrains-mono:500,600|plus-jakarta-sans:400,500,600,700|space-grotesk:600,700" rel="stylesheet" />

        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="bg-[#F8FAFC] font-sans text-[#1E293B] antialiased selection:bg-[#EEF2FF] selection:text-[#312E81]">
        @inertia
    </body>
</html>
