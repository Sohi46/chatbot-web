@extends('layouts.public')
@section('title', 'Kontak')
@section('content')
<main class="page-main">
@include('partials.page_hero', [
    'pageTag' => 'Hubungi Kami',
    'pageHeading' => 'Kontak Teleport',
    'pageLead' => 'Tim kami siap membantu pemasangan baru, gangguan, dan informasi layanan',
])

<section class="section kontak-section">
    <div class="container kontak-layout">
        <aside class="kontak-aside">
            <div class="kontak-card">
                <h3>WhatsApp CS</h3>
                <p>Respon cepat untuk pemasangan baru dan bantuan teknis.</p>
                <a href="{{ $whatsappUrl }}" class="btn btn-whatsapp-cta" target="_blank" rel="noopener noreferrer">Chat {{ $whatsappDisplay }}</a>
            </div>
            <div class="kontak-card">
                <h3>TeleBot AI</h3>
                <p>Asisten virtual 24/7 — cek paket, promo, dan status area.</p>
                <button type="button" class="btn btn-primary" onclick="openChat('Halo TeleBot!')">Buka TeleBot</button>
            </div>
            <div class="kontak-card kontak-card-muted">
                <h3>Email Langsung</h3>
                <p><a href="mailto:{{ $companyEmail }}">{{ $companyEmail }}</a></p>
            </div>
            <div class="kontak-card kontak-card-muted">
                <h3>Alamat</h3>
                <p>{!! nl2br(e($companyAddress)) !!}</p>
            </div>
        </aside>

        <div class="kontak-form-panel">
            <h2>Kirim Pesan via Email</h2>
            <p class="kontak-form-lead">Isi form di bawah — tim kami akan membalas melalui email.</p>

            @if(session('contact_success'))
                <div class="kontak-alert kontak-alert-success" role="status">{{ session('contact_success') }}</div>
            @endif
            @if(session('contact_error'))
                <div class="kontak-alert kontak-alert-error" role="alert">{{ session('contact_error') }}</div>
            @endif

            <form method="POST" action="{{ route('kontak.submit') }}" class="kontak-form">
                @csrf
                <div class="form-group">
                    <label for="kontak-nama">Nama Lengkap <span class="req">*</span></label>
                    <input type="text" id="kontak-nama" name="nama" required maxlength="120"
                        value="{{ old('nama') }}" placeholder="Nama Anda">
                </div>
                <div class="form-group">
                    <label for="kontak-email">Email <span class="req">*</span></label>
                    <input type="email" id="kontak-email" name="email" required maxlength="120"
                        value="{{ old('email') }}" placeholder="email@contoh.com">
                </div>
                <div class="form-group">
                    <label for="kontak-pesan">Pesan <span class="req">*</span></label>
                    <textarea id="kontak-pesan" name="pesan" rows="6" required
                        placeholder="Tulis pertanyaan atau kebutuhan Anda...">{{ old('pesan') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Kirim Pesan</button>
            </form>
        </div>
    </div>
</section>
</main>
@endsection
