<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="PT. Teleport Data Persada - Provider internet fiber optik terpercaya. Paket rumahan & bisnis hingga 200 Mbps.">
    <title>@yield('title', 'Teleport.Net') — PT. Teleport Data Persada</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v={{ time() }}" sizes="512x512">
    <link rel="shortcut icon" type="image/png" href="{{ asset('favicon.png') }}?v={{ time() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400..600&family=Plus+Jakarta+Sans:wght@500..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/public.css') }}?v={{ filemtime(public_path('assets/css/public.css')) }}">
    <link rel="stylesheet" href="{{ asset('widget/css/widget.css') }}">
    @stack('head')
</head>
<body class="{{ !empty($isHome) ? 'page-home' : 'page-inner' }}">
<header class="navbar {{ !empty($isHome) ? '' : 'navbar-solid' }}" id="navbar">
    <div class="container navbar-inner">
        <a href="{{ route('home') }}" class="logo">
            <img src="{{ asset('assets/images/logo-teleport.png') }}?v={{ time() }}" alt="Teleport.Net" class="logo-img" width="160" height="40">
        </a>
        <nav class="nav-menu" id="navMenu" aria-label="Navigasi utama">
            @php
                $nav = [
                    ['slug' => 'beranda', 'label' => 'Beranda', 'route' => 'home'],
                    ['slug' => 'profil', 'label' => 'Profil', 'route' => 'profil'],
                    ['slug' => 'paket', 'label' => 'Paket', 'route' => 'packages'],
                    ['slug' => 'promo', 'label' => 'Promo', 'route' => 'promo'],
                    ['slug' => 'faq', 'label' => 'FAQ', 'route' => 'faq'],
                    ['slug' => 'kontak', 'label' => 'Kontak', 'route' => 'kontak'],
                    ['slug' => 'lokasi', 'label' => 'Lokasi', 'route' => 'lokasi'],
                ];
                $current = $currentPage ?? '';
            @endphp
            @foreach($nav as $item)
                <a href="{{ route($item['route']) }}" @if($current === $item['slug']) class="active" aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <div class="nav-actions">
            <a href="{{ $whatsappUrl ?? '#' }}" class="btn-whatsapp hide-mobile" target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            </a>
            <a href="{{ route('order.create') }}" class="btn btn-primary btn-sm nav-cta-btn">
                <span class="nav-cta-long">Pasang Sekarang</span>
                <span class="nav-cta-short">Pasang</span>
            </a>
            <button class="nav-toggle" id="navToggle" type="button" aria-label="Menu" aria-expanded="false" aria-controls="navMenu">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>

@yield('content')

<footer class="footer" id="kontak">
    <div class="container footer-grid">
        <div class="footer-brand">
            <div class="logo">
                <img src="{{ asset('assets/images/logo-teleport.png') }}?v={{ time() }}" alt="Teleport.Net" class="logo-img" width="160" height="40">
            </div>
            <p>PT. Teleport Data Persada<br>Penyedia layanan internet fiber optik terpercaya sejak 2020.</p>
            <div class="social-links">
                <a href="#" aria-label="Facebook">f</a>
                <a href="#" aria-label="Instagram">ig</a>
                <a href="{{ $whatsappUrl ?? '#' }}" class="social-wa" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </a>
            </div>
        </div>
        <div class="footer-col">
            <h4>Layanan</h4>
            <a href="{{ route('packages') }}">Paket Internet</a>
            <a href="{{ route('promo') }}">Promo</a>
            <a href="{{ route('order.create') }}">Pasang Baru</a>
            <a href="{{ route('lokasi') }}">Cek Lokasi</a>
        </div>
        <div class="footer-col">
            <h4>Bantuan</h4>
            <a href="{{ route('faq') }}">FAQ</a>
            <a href="#" onclick="openChat('Internet lambat');return false">Bantuan Teknis</a>
            <a href="#" onclick="openChat('Panduan reset modem');return false">Troubleshooting</a>
            <a href="{{ route('profil') }}">Profil Perusahaan</a>
        </div>
        <div class="footer-col">
            <h4>Kontak</h4>
            <p>
                <a href="{{ $whatsappUrl ?? '#' }}" class="footer-wa-link" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    <strong>{{ $whatsappDisplay ?? '' }}</strong>
                </a>
            </p>
            <p><a href="mailto:{{ $companyEmail ?? 'cs@teleport.co.id' }}">✉️ {{ $companyEmail ?? 'cs@teleport.co.id' }}</a></p>
            <p>📍 {!! nl2br(e($companyAddress ?? 'Jakarta, Indonesia')) !!}</p>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <p>&copy; {{ date('Y') }} PT. Teleport Data Persada. All rights reserved.</p>
        </div>
    </div>
</footer>

<div id="telebot-container"
     data-telebot-auto
     data-telebot-api="{{ rtrim(config('app.url'), '/') }}/api/telebot"></div>
@php
    $teleportPage = array_merge([
        'isHome' => ! empty($isHome),
        'packagesCarousel' => false,
        'layananCarousel' => false,
    ], $pageOptions ?? []);
@endphp
<script>
window.TELEPORT_PAGE = @json($teleportPage);
</script>
<script src="{{ asset('widget/js/config.js') }}?v={{ time() }}"></script>
<script src="{{ asset('widget/js/api.js') }}?v={{ time() }}"></script>
<script src="{{ asset('widget/js/storage.js') }}?v={{ time() }}"></script>
<script src="{{ asset('widget/js/ui.js') }}?v={{ time() }}"></script>
<script src="{{ asset('widget/js/telebot.js') }}?v={{ time() }}"></script>
<script src="{{ asset('assets/js/public.js') }}?v={{ time() }}"></script>
@stack('scripts')
</body>
</html>
