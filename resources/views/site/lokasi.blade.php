@extends('layouts.public')
@section('title', 'Cakupan Area')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@section('content')
<main class="page-main">
@include('partials.page_hero', [
    'pageTag' => 'Area Layanan',
    'pageHeading' => 'Cek Ketersediaan di Area Anda',
    'pageLead' => 'Teleport terus memperluas jaringan fiber optik di berbagai kota',
])

<section class="section coverage-section">
    <div class="container">
        <div class="coverage-layout">
            <div class="coverage-info">
                <div class="coverage-list" id="coverageList">
                    @foreach($coverageAreas as $area)
                        <button type="button"
                            class="coverage-item {{ $area['status'] === 'soon' ? 'soon' : 'active' }}"
                            data-coverage-id="{{ $area['id'] }}">
                            <span class="dot"></span>
                            {{ $area['nama'] }}
                            {{ $area['status'] === 'soon' ? ' — Segera Hadir' : '' }}
                        </button>
                    @endforeach
                </div>
                <button type="button" class="btn btn-primary" onclick="openChat('Cek coverage area saya: ')">Cek Coverage via Chat →</button>
            </div>
            <div class="coverage-map">
                <div id="coverageMap" aria-label="Peta cakupan layanan Teleport"></div>
                <div class="coverage-map-legend">
                    <span class="legend-item"><i class="legend-dot active"></i> Area aktif</span>
                    <span class="legend-item"><i class="legend-dot soon"></i> Segera hadir</span>
                </div>
            </div>
        </div>
        <script type="application/json" id="coverageData">{!! json_encode($coverageAreas, JSON_UNESCAPED_UNICODE) !!}</script>
    </div>
</section>
</main>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="{{ asset('assets/js/leaflet-osm.js') }}"></script>
<script src="{{ asset('assets/js/coverage-map.js') }}"></script>
@endpush
