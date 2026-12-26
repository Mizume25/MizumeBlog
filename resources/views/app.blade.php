@php
    // Obra, post y autor la envían desde su controlador (withViewData); las demás, por el nombre de la ruta
    $meta = value($meta ?? null) ?? \App\Support\PageMeta::forRequest(request());
    $canonical = \App\Support\PageMeta::canonical(request());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia>{{ $meta->documentTitle() }}</title>

    {{-- Buscadores y vistas previas al compartir (App\Support\PageMeta) --}}
    <meta name="description" content="{{ $meta->description }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:type" content="{{ $meta->type }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'en' ? 'en_US' : 'es_ES' }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:title" content="{{ $meta->title }}">
    <meta property="og:description" content="{{ $meta->description }}">
    <meta property="og:image" content="{{ $meta->image }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="{{ \App\Services\ShareCardService::WIDTH }}">
    <meta property="og:image:height" content="{{ \App\Services\ShareCardService::HEIGHT }}">
    <meta property="og:image:alt" content="{{ $meta->title }}">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" type="image/x-icon" href="{{ asset('IMG/IconApp.png') }}">

    @routes(nonce: \Illuminate\Support\Facades\Vite::cspNonce())
    @viteReactRefresh
    @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
    @inertiaHead
</head>

<body class="font-sans antialiased">
    @inertia
</body>

</html>
