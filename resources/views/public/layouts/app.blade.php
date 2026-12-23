@php($settings = app(\App\Services\AppSettingsService::class))
@php($brand = $settings->all())
@php($shellNavigation = ($viewer['navigation'] ?? null) ?: $settings->publicShellNavigation())
{{-- LAYOUT PUBLIK BARU (acuan desain Stitch Des 2026). --}}
{{-- Layout sebelum redesign tetap tersedia di public/layouts/legacy.blade.php; aktifkan dengan ?ui=lama. --}}
{{-- Keep Salamaid branding global; organization colors apply only on its profile page. --}}
@php($publicOrganization = $organization ?? null)
@php($publicPrimary = filled($publicOrganization?->primary_color) ? $publicOrganization->primary_color : ($brand['primary_color'] ?? '#BC0004'))
@php($publicSecondary = filled($publicOrganization?->secondary_color) ? $publicOrganization->secondary_color : ($brand['primary_soft_color'] ?? '#FFF0EF'))
@php($metaDescription = $description ?? 'Salamaid — platform gotong royong dan donasi terpercaya.')
@php($canonical = $canonical ?? url()->current())
@php($authGuardedRoutes = ['public.inbox', 'public.donations', 'public.account'])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $brand['primary_color'] ?? '#BC0004' }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:title" content="{{ $title ?? 'Salamaid' }} · {{ $brand['app_name'] ?? 'Salamaid' }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if (!empty($ogImage))<meta property="og:image" content="{{ $ogImage }}">@endif
    @stack('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,1,0&display=swap" rel="stylesheet">
    <title>{{ $title ?? 'Salamaid' }} · {{ $brand['app_name'] ?? 'Salamaid' }}</title>
    @php($resolvedFavicon = app(\App\Services\AppSettingsService::class)->resolveFaviconUrl($faviconUrl ?? null))
    <link rel="icon" href="{{ $resolvedFavicon }}?v=salamaid-20261214">
    <link rel="apple-touch-icon" href="{{ $resolvedFavicon }}">
    @vite(['resources/css/public.css', 'resources/css/public-responsive.css', 'resources/css/public-home.css', 'resources/css/public-partner.css', 'resources/css/public-partner-form.css', 'resources/css/public-partner-select.css', 'resources/css/public-partner-status.css', 'resources/css/public-program-overrides.css', 'resources/css/public-detail.css', 'resources/css/public-campaign-media.css', 'resources/css/public-organization-profile.css', 'resources/css/public-checkout.css', 'resources/css/public-payment.css', 'resources/css/public-account.css', 'resources/css/public-shell.css', 'resources/css/public-stitch.css', 'resources/js/public.js'])
</head>
<body class="ps-body {{ request()->routeIs('public.campaigns.show') ? 'public-campaign-route' : '' }}" data-authenticated="{{ auth()->check() ? '1' : '0' }}" style="--public-primary: {{ $publicPrimary }}; --public-primary-soft: {{ $publicSecondary }}; --public-brand-primary: {{ $brand['primary_color'] ?? '#BC0004' }}; --public-brand-primary-soft: {{ $brand['primary_soft_color'] ?? '#FFF0EF' }};">
<a class="ps-skip" href="#ps-main">Lewati ke konten utama</a>

<header class="ps-header">
    <div class="ps-header__bar">
        <a class="ps-header__brand" href="{{ route('public.home') }}" aria-label="{{ $brand['app_name'] ?? 'Salamaid' }} · Beranda">
@php($shellLogo = $brand['public_logo_url'] ?? null ?: ($brand['logo_url'] ?? null))
            @if (! empty($shellLogo))
                <img src="{{ $shellLogo }}" alt="{{ $brand['app_name'] ?? 'Salamaid' }}">
            @else
                <span class="ps-header__fallback">{{ $brand['brand_icon'] ?? 'S' }}</span>
            @endif
        </a>
        @if ($viewer['organization'] ?? null)
            <span class="ps-header__pill"><span class="material-symbols-outlined" aria-hidden="true">verified</span>Mitra terverifikasi</span>
        @endif
        <button class="ps-header__action" type="button" data-shell-search-toggle aria-expanded="false" aria-controls="ps-search" aria-label="Pencarian">
            <span class="material-symbols-outlined" aria-hidden="true">search</span>
        </button>
        @if ($viewer['authenticated'] ?? false)
            <a class="ps-header__action" href="{{ route('public.inbox') }}" aria-label="Inbox{{ ($viewer['unreadCount'] ?? 0) > 0 ? ', '.$viewer['unreadCount'].' belum dibaca' : '' }}">
                <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
                @if (($viewer['unreadCount'] ?? 0) > 0)<span class="ps-header__dot" aria-hidden="true"></span>@endif
            </a>
        @endif
    </div>
    <form class="ps-search" id="ps-search" method="GET" action="{{ route('public.program') }}" role="search" hidden>
        <span class="material-symbols-outlined" aria-hidden="true">search</span>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kampanye atau lembaga..." aria-label="Cari kampanye atau lembaga">
        <button type="submit">Cari</button>
    </form>
</header>

<main class="ps-main" id="ps-main">@yield('content')</main>

<footer class="ps-footer">
    <nav class="ps-footer__links" aria-label="Tautan lainnya">
        <a href="{{ route('public.organizations.index') }}">Lembaga</a>
        <a href="{{ auth()->check() ? route('public.donations') : route('public.login') }}">Donasi Saya</a>
        <a href="{{ route('public.partner') }}">Jadi Mitra</a>
        <a href="{{ route('public.about') }}">Tentang</a>
        <a href="{{ route('public.help') }}">Bantuan</a>
        <a href="{{ route('public.contact') }}">Kontak</a>
        <a href="{{ route('public.privacy') }}">Privasi</a>
        <a href="{{ route('public.terms') }}">Syarat &amp; Ketentuan</a>
    </nav>
    <p class="ps-footer__legal">
        © {{ date('Y') }} {{ $brand['app_name'] ?? 'Salamaid' }}@if (!empty($brand['contact_email'])) · {{ $brand['contact_email'] }}@endif
    </p>
    <p class="ps-footer__switch">
        <a href="{{ request()->fullUrlWithQuery(['ui' => 'lama']) }}" rel="nofollow">Gunakan tampilan lama</a>
    </p>
</footer>

@php($shellFab = $viewer['fab'] ?? null)
<nav class="ps-tabbar" aria-label="Navigasi utama">
    @php($half = $shellFab ? (int) ceil(count($shellNavigation) / 2) : null)
    @foreach ($shellNavigation as $index => $item)
        @php($needsAuth = in_array($item['route'], $authGuardedRoutes, true) && ! auth()->check())
        <a class="ps-tabbar__item {{ request()->routeIs($item['route']) ? 'is-active' : '' }}"
           href="{{ $needsAuth ? route('public.login') : route($item['route']) }}"
           @if (request()->routeIs($item['route'])) aria-current="page" @endif>
            <span class="material-symbols-outlined" aria-hidden="true">{{ $item['icon'] }}</span>
            <small>{{ $item['label'] }}</small>
        </a>
        @if ($shellFab && $loop->iteration === $half)
            <a class="ps-tabbar__fab" href="{{ $shellFab['url'] }}">
                <span class="ps-tabbar__fab-button"><span class="material-symbols-outlined" aria-hidden="true">add</span></span>
                <small>{{ $shellFab['label'] }}</small>
            </a>
        @endif
    @endforeach
</nav>

@stack('scripts')
</body>
</html>
