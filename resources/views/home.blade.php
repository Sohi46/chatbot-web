@extends('layouts.public')

@section('title', 'Internet Fiber Optik Cepat & Stabil')

@section('content')
<main>
<section class="hero" id="beranda">
    <div class="hero-bg">
        <canvas id="heroParticles" class="hero-particles" aria-hidden="true"></canvas>
        <div class="hero-grid"></div>
        <div class="hero-glow"></div>
        <div class="hero-orb hero-orb-1"></div>
        <div class="hero-orb hero-orb-2"></div>
    </div>
    <div class="container hero-content">
        <div class="hero-badge"><span class="hero-badge-dot"></span> Fiber Optik Pure — Jabodetabek & Jawa</div>
        <h1>Internet Super Cepat<br><span class="gradient-text">Tanpa Batas Kecepatan</span></h1>
        <p class="hero-desc">Nikmati koneksi fiber optik stabil hingga <strong>200 Mbps</strong> untuk streaming 4K, gaming online, WFH, dan bisnis. Didukung TeleBot AI Assistant 24/7.</p>
        <div class="hero-cta">
            <a href="#paket" class="btn btn-primary btn-lg">Cek Paket & Harga</a>
            <a href="{{ route('lokasi') }}" class="btn btn-ghost btn-lg">Cek Lokasi →</a>
        </div>
        <div class="hero-stats">
            <div class="stat-item"><strong data-count="50000">50K+</strong><span>Pelanggan Aktif</span></div>
            <div class="stat-item"><strong>99.5%</strong><span>Uptime Jaringan</span></div>
            <div class="stat-item"><strong>24/7</strong><span>Customer Support</span></div>
            <div class="stat-item"><strong>&lt;3 hr</strong><span>Respon Gangguan</span></div>
        </div>
    </div>
    <div class="hero-visual">
        <div class="speed-card">
            <div class="speed-header">
                <div class="speed-label">Kecepatan Download</div>
                <span class="speed-live">Live</span>
            </div>
            <div class="speed-value"><span id="speedCounter">100</span> <small>Mbps</small></div>
            <div class="speed-bar"><div class="speed-fill"></div></div>
            <div class="speed-tags"><span>Streaming 4K</span><span>Gaming</span><span>WFH</span></div>
        </div>
    </div>
</section>

<section class="trust-bar">
    <div class="container">
        <ul class="trust-list">
            <li class="trust-item"><span class="trust-icon" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12l5 5L20 7"/></svg></span><span class="trust-label">Instalasi Gratis*</span></li>
            <li class="trust-item"><span class="trust-icon" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12l5 5L20 7"/></svg></span><span class="trust-label">Router WiFi Included</span></li>
            <li class="trust-item"><span class="trust-icon" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12l5 5L20 7"/></svg></span><span class="trust-label">Unlimited Fair Usage</span></li>
            <li class="trust-item"><span class="trust-icon" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12l5 5L20 7"/></svg></span><span class="trust-label">Garansi Uptime 99.5%</span></li>
            <li class="trust-item"><span class="trust-icon" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12l5 5L20 7"/></svg></span><span class="trust-label">Support AI + Teknisi</span></li>
        </ul>
    </div>
</section>

@include('partials.pricing', [
    'pricingCatalog' => $pricingCatalog,
    'paketShowHeader' => true,
    'paketShowMoreLink' => true,
])

@include('partials.section_promo', [
    'promos' => $promos,
    'promoShowHeader' => true,
    'promoShowMoreLink' => true,
])

@include('partials.section_steps', ['langganan' => $langganan])

@include('partials.section_layanan', [
    'fitur' => $fitur,
    'sectionTitle' => $sectionTitle,
])

<section class="cta-banner">
    <div class="container cta-inner">
        <div>
            <h2>Siap Nikmati Internet Super Cepat?</h2>
            <p>Hubungi kami sekarang atau chat dengan TeleBot untuk konsultasi gratis.</p>
        </div>
        <div class="cta-buttons">
            <a href="{{ $whatsappUrl }}" class="btn btn-whatsapp-cta btn-lg" target="_blank" rel="noopener noreferrer">WhatsApp</a>
            <a href="{{ route('packages') }}" class="btn btn-accent btn-lg">Lihat Paket Internet</a>
        </div>
    </div>
</section>
</main>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/hero-particles.js') }}?v={{ filemtime(public_path('assets/js/hero-particles.js')) }}"></script>
@endpush
