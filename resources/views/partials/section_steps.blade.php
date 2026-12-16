@php
    $steps = $langganan ?? [];
    $stepsTag = (string) ($steps['tag'] ?? 'Mudah & Cepat');
    $stepsTitle = (string) ($steps['title'] ?? 'Cara Berlangganan');
    $stepsLead = (string) ($steps['lead'] ?? 'Pasang internet baru hanya 4 langkah sederhana');
    $stepsCtaLabel = (string) ($steps['cta_label'] ?? 'Mulai Pendaftaran Sekarang');
    $stepsCtaMessage = (string) ($steps['cta_message'] ?? 'Saya mau pasang internet baru');
    $stepsItems = $steps['steps'] ?? [];
@endphp
<section class="section steps-section" id="cara-daftar">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">{{ $stepsTag }}</span>
            <h2>{{ $stepsTitle }}</h2>
            <p>{{ $stepsLead }}</p>
        </div>
        <div class="steps-grid">
            @foreach($stepsItems as $idx => $step)
            <div class="step-card reveal">
                <div class="step-num">{{ $idx + 1 }}</div>
                <h3>{{ $step['title'] ?? '' }}</h3>
                <p>{{ $step['description'] ?? '' }}</p>
            </div>
            @endforeach
        </div>
        <div class="steps-cta">
            <button type="button" class="btn btn-primary btn-lg" onclick="openChat(@json($stepsCtaMessage))">{{ $stepsCtaLabel }}</button>
        </div>
    </div>
</section>
