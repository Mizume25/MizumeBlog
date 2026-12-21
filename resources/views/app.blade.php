<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia>{{ config('app.name', 'MizumeBlog') }}</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('IMG/IconApp.png') }}">

    @routes(nonce: \Illuminate\Support\Facades\Vite::cspNonce())
    @viteReactRefresh
    @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
    @inertiaHead
    {{-- Las tipografías se sirven desde la propia web (app.css): así ningún tercero recibe la IP del visitante --}}
    {{-- Google Analytics se carga desde resources/js/lib/analytics.ts, solo con consentimiento --}}
</head>

<body class="font-sans antialiased">
    @inertia
</body>

</html>
