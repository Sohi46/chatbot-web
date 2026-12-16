<section class="section promo-section" id="promo">
    <div class="container">
        @if(!empty($promoShowHeader))
        <div class="section-header light">
            <span class="section-tag">Penawaran Spesial</span>
            <h2>Promo & Diskon Terbaru</h2>
        </div>
        @endif
        <div class="promo-grid">
            @forelse($promos ?? [] as $promo)
                <div class="promo-card">
                    <div class="promo-discount">
                        @if(!empty($promo->diskon_persen) && (float) $promo->diskon_persen > 0)
                            {{ (int) $promo->diskon_persen }}% OFF
                        @elseif(!empty($promo->diskon_nominal) && (float) $promo->diskon_nominal > 0)
                            Rp {{ number_format((float) $promo->diskon_nominal, 0, ',', '.') }}
                        @else
                            🎁
                        @endif
                    </div>
                    <h3>{{ $promo->judul }}</h3>
                    <p>{{ $promo->deskripsi }}</p>
                    @if($promo->kode_promo)
                        <div class="promo-code">Kode: <strong>{{ $promo->kode_promo }}</strong></div>
                    @endif
                    @if($promo->berakhir)
                        <small>Berlaku hingga {{ \Illuminate\Support\Carbon::parse($promo->berakhir)->format('d M Y') }}</small>
                    @endif
                </div>
            @empty
                <div class="promo-card">
                    <div class="promo-discount">50% OFF</div>
                    <h3>Promo New Customer</h3>
                    <p>Diskon 50% untuk 3 bulan pertama paket Plus 50 ke atas.</p>
                    <div class="promo-code">Kode: <strong>NEWTDP50</strong></div>
                </div>
                <div class="promo-card">
                    <div class="promo-discount">🎁</div>
                    <h3>Gratis Upgrade Speed</h3>
                    <p>Upgrade kecepatan gratis 1 bulan untuk pelanggan setia Teleport.</p>
                    <div class="promo-code">Kode: <strong>UPGRADE2025</strong></div>
                </div>
            @endforelse
        </div>
        <div class="promo-cta">
            <button type="button" class="btn btn-accent btn-lg" onclick="openChat('Saya ingin klaim promo Teleport')">Klaim Promo via TeleBot →</button>
        </div>
        @if(!empty($promoShowMoreLink))
            <p class="section-more-link section-more-link-light"><a href="{{ route('promo') }}">Lihat semua promo →</a></p>
        @endif
    </div>
</section>
