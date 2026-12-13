{{--
    Public website layout (MAYA Foundation). Pages: @extends('layouts.website.app')
    Sections: content, meta_title, meta_description, meta_og_image. Stacks: styles, scripts.
--}}
@php
    $org = config('greeting_card.organization');
    $event = config('greeting_card.event');
    $siteLogoId = \App\Models\Setting::get('site_logo', null, 'general');
    $logoUrl = ($siteLogoId ? file_path($siteLogoId) : null) ?: asset($org['logo']);
    $metaTitle = trim($__env->yieldContent('meta_title')) ?: $event['name_bn'];
    $metaDescription = trim($__env->yieldContent('meta_description')) ?: $event['name_en'] . ' — ' . $org['name'];
@endphp
<!DOCTYPE html>
<html lang="bn">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $metaTitle }} | {{ $org['name'] }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="theme-color" content="#0f3169">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $org['name'] }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('meta_og_image')
        <meta property="og:image" content="@yield('meta_og_image')">
    @endif

    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('fonts/greeting-card/hind-siliguri.css') }}">
    @vite(['resources/css/app.css'])
    @stack('styles')
</head>

<body class="flex min-h-screen flex-col bg-slate-50 font-bangla text-slate-800 antialiased">
    @include('layouts.website.partials.header', ['org' => $org, 'event' => $event, 'logoUrl' => $logoUrl])

    <main class="flex-1">
        @yield('content')
    </main>

    @include('layouts.website.partials.footer', ['org' => $org, 'event' => $event, 'logoUrl' => $logoUrl])

    @stack('scripts')
    <x-device-fingerprint-script />
</body>

</html>
