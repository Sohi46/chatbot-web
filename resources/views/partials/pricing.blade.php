@php
    $showHeader = $paketShowHeader ?? true;
    $showMoreLink = $paketShowMoreLink ?? false;
    $catalog = $pricingCatalog ?? ['retail' => [], 'business' => [], 'premium' => []];
@endphp

<section class="section packages-section pricing-all" id="paket">
    <div class="container">
        @if($showHeader)
        <div class="section-header">
            <span class="section-tag">Pilihan Paket</span>
            <h2>Paket Internet Fiber Optic</h2>
            <p>Pilih paket sesuai kebutuhan rumah tangga maupun bisnis Anda</p>
        </div>
        @endif

        <div class="packages-carousel-wrap">
            <button type="button" class="packages-nav packages-prev" id="packagesPrev" aria-label="Paket sebelumnya">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg>
            </button>
            <div class="packages-carousel-viewport" id="packagesCarouselViewport">
                <div class="packages-carousel-track" id="packagesCarousel">
                    @foreach($catalog['retail'] as $pkg)
                        <article class="package-card pricing-card-retail {{ !empty($pkg['popular']) ? 'popular' : '' }}">
                            @if(!empty($pkg['badge']))
                                <div class="popular-badge">{{ $pkg['badge'] }}</div>
                            @endif
                            <div class="pricing-retail-speed">{{ (int) $pkg['mbps'] }} Mbps</div>
                            <div class="package-price pricing-retail-price">
                                <span class="price-amount">Rp {{ number_format((float) $pkg['harga'], 0, ',', '.') }}</span>
                                <span class="price-period">/bln</span>
                            </div>
                            <ul class="package-features pricing-retail-features">
                                @foreach($pkg['fitur'] as $f)
                                    <li>{{ $f }}</li>
                                @endforeach
                            </ul>
                            <a href="{{ route('order.create', ['paket' => $pkg['slug']]) }}" class="btn {{ !empty($pkg['popular']) ? 'btn-primary' : 'btn-outline' }} btn-block">Pilih Paket</a>
                        </article>
                    @endforeach

                    @foreach($catalog['business'] as $pkg)
                        <article class="package-card pricing-card-business">
                            <span class="pricing-business-badge">{{ $pkg['badge'] }}</span>
                            <div class="pricing-business-label">{{ $pkg['label'] }}</div>
                            <div class="pricing-business-speed">
                                {{ $pkg['mbps'] }} {{ $pkg['unit'] }}
                            </div>
                            <div class="pricing-business-price">
                                Rp {{ number_format((float) $pkg['harga'], 0, ',', '.') }} <span>/ bln</span>
                            </div>
                            <ul class="pricing-business-features">
                                @foreach($pkg['fitur'] as $f)
                                    <li>{{ $f }}</li>
                                @endforeach
                            </ul>
                            <a href="{{ route('order.create', ['paket' => $pkg['slug']]) }}" class="btn pricing-btn-gold btn-block">Pilih Paket</a>
                        </article>
                    @endforeach
                </div>
            </div>
            <button type="button" class="packages-nav packages-next" id="packagesNext" aria-label="Paket selanjutnya">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
            </button>
        </div>
        <div class="packages-progress" id="packagesProgress" aria-hidden="true"><span></span></div>
        <p class="packages-swipe-hint">Geser untuk lihat paket lainnya</p>
        @if($showMoreLink)
            <p class="section-more-link"><a href="{{ route('packages') }}">Lihat semua paket & cara daftar →</a></p>
        @endif
    </div>
</section>

<section class="section pricing-premium">
    <div class="container">
        <div class="pricing-premium-header">
            <h2>Paket Premium (FO &amp; Microwave)</h2>
        </div>
        <div class="pricing-premium-grid">
            @foreach($catalog['premium'] as $pkg)
                <article class="pricing-card-premium {{ !empty($pkg['featured']) ? 'featured' : '' }}">
                    @if(!empty($pkg['badge']))
                        <span class="pricing-premium-badge">{{ $pkg['badge'] }}</span>
                    @endif
                    <h3>{{ $pkg['title'] }}</h3>
                    <p class="pricing-premium-caps">{{ $pkg['caps'] }}</p>
                    <div class="pricing-premium-price">{{ $pkg['harga_label'] ?? 'Harga Call' }}</div>
                    <ul class="pricing-premium-features">
                        @foreach($pkg['fitur'] as $f)
                            <li class="icon-{{ $pkg['icon'] ?? 'pin' }}">{{ $f }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ $pkg['href'] }}"
                       class="btn {{ !empty($pkg['featured']) ? 'pricing-btn-gold-solid' : 'pricing-btn-gold-outline' }} btn-block"
                       @if(!empty($pkg['external'])) target="_blank" rel="noopener noreferrer" @endif>{{ $pkg['btn'] }}</a>
                </article>
            @endforeach
        </div>
    </div>
</section>
