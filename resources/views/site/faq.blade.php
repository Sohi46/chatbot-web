@extends('layouts.public')
@section('title', 'FAQ')
@section('content')
<main class="page-main">
@include('partials.page_hero', [
    'pageTag' => 'Bantuan',
    'pageHeading' => 'Pertanyaan Umum (FAQ)',
    'pageLead' => 'Jawaban singkat seputar layanan Teleport',
])

<section class="section faq-section">
    <div class="container">
        <div class="faq-list">
            @forelse($faqs as $faq)
                <div class="faq-item">
                    <button class="faq-question" type="button" onclick="toggleFaq(this)">
                        {{ $faq->pertanyaan }}
                        <span class="faq-icon">+</span>
                    </button>
                    <div class="faq-answer"><p>{!! nl2br(e($faq->jawaban)) !!}</p></div>
                </div>
            @empty
                <div class="faq-item">
                    <button class="faq-question" type="button" onclick="toggleFaq(this)">Bagaimana cara berlangganan? <span class="faq-icon">+</span></button>
                    <div class="faq-answer"><p>Daftar via website, chat TeleBot, atau WhatsApp CS. Tim kami hubungi Anda dalam 1x24 jam.</p></div>
                </div>
            @endforelse
        </div>
        <p class="faq-more">Masih ada pertanyaan? <button type="button" class="link-btn" onclick="openChat('Saya punya pertanyaan')">Tanya TeleBot sekarang →</button></p>
    </div>
</section>
</main>
@endsection
