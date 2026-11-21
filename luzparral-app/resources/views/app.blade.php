<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="asset-base-url" content="{{ rtrim(asset(''), '/') }}">

        <title inertia>{{ config('app.name', 'SIGCEL Luzparral') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-sigcel-fondo-blanco.png') }}">

        <!-- Scripts -->
        @routes(nonce: Vite::cspNonce())
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
