@extends('admin.layout')
@section('heading', 'Cakupan Area')
@section('title', 'Area')
@section('subtitle', 'Wilayah layanan & peta coverage di website')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<style>
.coverage-pin{width:18px;height:18px;border-radius:50%;background:var(--pin-color,#10B981);box-shadow:0 0 0 6px var(--pin-ring,rgba(16,185,129,.25))}
.coverage-pin span{display:block;width:100%;height:100%;border-radius:50%}
</style>
@endpush

@section('content')
@php $canWrite = $canWrite ?? false; @endphp
<div class="card">
    <h2>Preview Peta Coverage</h2>
    <p class="text-muted">Area yang berstatus <strong>aktif</strong> — tile map dari <strong>OpenStreetMap</strong> via Leaflet.</p>
    <div id="adminCoverageMap" class="admin-coverage-map" aria-label="Peta cakupan area layanan"></div>
    <div class="admin-map-legend">
        <span><i class="legend-dot" style="background:#0d6efd"></i> Jakarta (8 km)</span>
        <span><i class="legend-dot" style="background:#198754"></i> Jabodetabek luar (12–15 km)</span>
    </div>
</div>

@if($canWrite)
<div class="card">
    <h2>Tambah Area Layanan</h2>
    <form method="POST" action="{{ route('admin.areas.store') }}" id="form-tambah-area">
        @csrf
        <div class="form-row">
            <div class="form-group">
                <label>Kode (slug, unik)</label>
                <input type="text" name="kode" placeholder="jakarta" pattern="[a-z0-9\-]+" title="Huruf kecil, angka, strip" required>
            </div>
            <div class="form-group">
                <label>Nama Area</label>
                <input type="text" name="nama" required placeholder="Jakarta & Jabodetabek">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Latitude</label>
                <input type="number" name="latitude" step="0.0000001" required placeholder="-6.2088" value="-6.2088">
            </div>
            <div class="form-group">
                <label>Longitude</label>
                <input type="number" name="longitude" step="0.0000001" required placeholder="106.8456" value="106.8456">
            </div>
            <div class="form-group">
                <label>Status Cakupan</label>
                <select name="status">
                    <option value="active">Layanan aktif</option>
                    <option value="soon">Segera hadir</option>
                </select>
            </div>
            <div class="form-group">
                <label>Jarak (km)</label>
                <input type="number" name="jarak_km" step="0.01" min="0.1" value="8" required>
            </div>
            <div class="form-group">
                <label>Warna</label>
                <input type="color" name="warna" value="#0d6efd">
            </div>
        </div>
        <div class="form-group">
            <label>Pilih lokasi di peta</label>
            <div id="adminAreaPickMap" class="admin-area-pick-map" aria-label="Klik peta untuk mengisi koordinat"></div>
            <p class="text-muted form-hint">Klik titik di peta untuk mengisi latitude &amp; longitude otomatis.</p>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Urutan</label>
                <input type="number" name="urutan" value="0">
            </div>
            <div class="form-group">
                <label>Tampil di website</label>
                <select name="aktif">
                    <option value="1">Aktif</option>
                    <option value="0">Sembunyikan</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Tambah Area</button>
    </form>
</div>
@endif

<div class="card">
    <h2>Daftar Area Layanan</h2>
    @if($areas->isEmpty())
        <p class="text-muted">Belum ada data.{{ $canWrite ? ' Tambah area lewat form di atas.' : '' }}</p>
    @else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Urutan</th>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Koordinat</th>
                    <th>Jarak</th>
                    <th>Warna</th>
                    <th>Status</th>
                    <th>Tampil</th>
                    @if($canWrite)<th>Aksi</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach($areas as $area)
                <tr>
                    <td>{{ (int) $area->urutan }}</td>
                    <td><code>{{ $area->kode }}</code></td>
                    <td>{{ $area->nama }}</td>
                    <td>{{ $area->latitude }}, {{ $area->longitude }}</td>
                    <td>{{ number_format((float) ($area->jarak_km ?? 8), 2) }} km</td>
                    <td>
                        <span class="admin-color-dot" style="background:{{ $area->warna ?: '#0d6efd' }}"></span>
                        <code>{{ $area->warna ?: '#0d6efd' }}</code>
                    </td>
                    <td>
                        <span class="badge badge-{{ $area->status === 'active' ? 'active' : 'pending' }}">
                            {{ $area->status === 'active' ? 'Aktif' : 'Segera hadir' }}
                        </span>
                    </td>
                    <td>{{ $area->aktif ? 'Ya' : 'Tidak' }}</td>
                    @if($canWrite)
                    <td>
                        <div class="btn-group btn-group-tight">
                            <button type="button" class="btn btn-sm btn-secondary" onclick="editArea(@js($area))">Edit</button>
                            <form method="POST" action="{{ route('admin.areas.destroy', $area->area_layanan_id) }}" style="display:inline" onsubmit="return confirm('Hapus area ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@if($canWrite)
<div class="card" id="edit-area" style="display:none">
    <h2>Edit Area Layanan</h2>
    <form id="edit-area-form" method="POST" action="#">
        @csrf @method('PUT')
        <div class="form-row">
            <div class="form-group">
                <label>Kode</label>
                <input type="text" name="kode" id="area-kode" required pattern="[a-z0-9\-]+">
            </div>
            <div class="form-group">
                <label>Nama Area</label>
                <input type="text" name="nama" id="area-nama" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Latitude</label>
                <input type="number" name="latitude" id="area-lat" step="0.0000001" required>
            </div>
            <div class="form-group">
                <label>Longitude</label>
                <input type="number" name="longitude" id="area-lng" step="0.0000001" required>
            </div>
            <div class="form-group">
                <label>Status Cakupan</label>
                <select name="status" id="area-status">
                    <option value="active">Layanan aktif</option>
                    <option value="soon">Segera hadir</option>
                </select>
            </div>
            <div class="form-group">
                <label>Jarak (km)</label>
                <input type="number" name="jarak_km" id="area-jarak" step="0.01" min="0.1" value="8" required>
            </div>
            <div class="form-group">
                <label>Warna</label>
                <input type="color" name="warna" id="area-warna" value="#0d6efd">
            </div>
        </div>
        <div class="form-group">
            <label>Perbarui lokasi di peta</label>
            <div id="adminAreaEditPickMap" class="admin-area-pick-map" aria-label="Klik peta untuk mengubah koordinat"></div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Urutan</label>
                <input type="number" name="urutan" id="area-urutan">
            </div>
            <div class="form-group">
                <label>Tampil di website</label>
                <select name="aktif" id="area-aktif">
                    <option value="1">Aktif</option>
                    <option value="0">Sembunyikan</option>
                </select>
            </div>
        </div>
        <div class="form-actions form-actions--inline">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn btn-outline" onclick="document.getElementById('edit-area').style.display='none'">Batal</button>
        </div>
    </form>
</div>
@endif

@php
$mapAreas = $areas->where('aktif', true)->map(fn ($a) => [
    'id' => (string) ($a->kode ?: $a->area_layanan_id),
    'nama' => $a->nama,
    'status' => $a->status === 'soon' ? 'soon' : 'active',
    'lat' => (float) $a->latitude,
    'lng' => (float) $a->longitude,
    'warna' => $a->warna ?: null,
    'jarak_km' => $a->jarak_km !== null ? (float) $a->jarak_km : 8,
])->values();
@endphp
<script type="application/json" id="adminCoverageData">{!! json_encode($mapAreas, JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="{{ asset('assets/js/leaflet-osm.js') }}"></script>
<script src="{{ asset('assets/js/admin-area-map.js') }}"></script>
@if($canWrite ?? false)
<script>
const AREA_UPDATE_BASE = @json(url('admin/areas'));

function editArea(d) {
    document.getElementById('edit-area').style.display = 'block';
    document.getElementById('edit-area-form').action = AREA_UPDATE_BASE + '/' + d.area_layanan_id;
    document.getElementById('area-kode').value = d.kode || '';
    document.getElementById('area-nama').value = d.nama || '';
    document.getElementById('area-lat').value = d.latitude;
    document.getElementById('area-lng').value = d.longitude;
    document.getElementById('area-status').value = d.status || 'active';
    document.getElementById('area-jarak').value = d.jarak_km ?? 8;
    document.getElementById('area-warna').value = d.warna || '#0d6efd';
    document.getElementById('area-urutan').value = d.urutan ?? 0;
    document.getElementById('area-aktif').value = d.aktif ? '1' : '0';
    if (typeof syncAdminAreaEditMap === 'function') {
        syncAdminAreaEditMap(d.latitude, d.longitude);
    }
    document.getElementById('edit-area').scrollIntoView({ behavior: 'smooth' });
}
</script>
@endif
@endpush
