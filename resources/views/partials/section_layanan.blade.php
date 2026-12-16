<section class="layanan-section" id="layanan">
    <div class="container layanan-head">
        <h2 class="layanan-title">{{ $sectionTitle ?? 'FITUR LAYANAN' }}</h2>
    </div>
    <div class="container">
        <div class="layanan-carousel-wrap">
            <button type="button" class="layanan-nav layanan-prev" id="layananPrev" aria-label="Fitur sebelumnya">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg>
            </button>
            <div class="layanan-carousel-viewport" id="layananCarouselViewport">
                <div class="layanan-carousel-track" id="layananCarousel">
                    @php
                        $serviceItems = ($fitur ?? collect())->isNotEmpty()
                            ? $fitur
                            : collect([
                                (object) ['judul' => 'Layanan Broadband Internet dari 20 - 200 Mbps', 'deskripsi' => 'Paket fiber optik untuk kebutuhan rumahan hingga bisnis.', 'ikon' => 'server'],
                                (object) ['judul' => 'Koneksi aman, cepat dan stabil', 'deskripsi' => 'Jaringan FTTH dengan monitoring 24/7.', 'ikon' => 'shield'],
                                (object) ['judul' => 'Koneksi menggunakan kabel RJ-45', 'deskripsi' => 'Dapat disambungkan ke router, firewall, atau LAN switch.', 'ikon' => 'ethernet'],
                                (object) ['judul' => 'Kapasitas bandwidth yang besar', 'deskripsi' => 'Bandwidth besar untuk akses lokal dan internasional.', 'ikon' => 'globe'],
                                (object) ['judul' => 'Gratis WiFi Router', 'deskripsi' => 'Router WiFi included tanpa biaya tambahan.', 'ikon' => 'wifi'],
                            ]);
                    @endphp
                    @foreach($serviceItems as $svc)
                        <article class="layanan-card">
                            <div class="layanan-card-icon">
                                @include('partials.service_icon', ['ikon' => $svc->ikon ?? 'server'])
                            </div>
                            <p class="layanan-card-text">{{ $svc->judul }}</p>
                            @if(!empty($svc->deskripsi))
                                <p class="layanan-card-sub">{{ $svc->deskripsi }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
            <button type="button" class="layanan-nav layanan-next" id="layananNext" aria-label="Fitur selanjutnya">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
            </button>
        </div>
        <div class="layanan-progress" id="layananProgress" aria-hidden="true"><span></span></div>
        <p class="layanan-swipe-hint">Geser untuk lihat fitur lainnya</p>
    </div>
</section>
