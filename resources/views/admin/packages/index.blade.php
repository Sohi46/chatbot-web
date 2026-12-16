@extends('admin.layout')

@section('heading', 'Paket Internet')
@section('title', 'Paket')

@section('subtitle')
{{ ($canWrite ?? false) ? 'Kelola paket, harga & paket premium' : 'Lihat paket & paket premium' }}
@endsection

@section('content')
@php $canWrite = (bool) ($canWrite ?? false); @endphp

@if($canWrite)
<div class="card">
    <h2>Tambah Paket Internet</h2>
    <form method="POST" action="{{ route('admin.packages.store') }}">
        @csrf
        <div class="form-row">
            <div class="form-group"><label>Nama Paket</label><input type="text" name="nama_paket" required></div>
            <div class="form-group"><label>Slug</label><input type="text" name="slug" placeholder="lite-20"></div>
            <div class="form-group"><label>Harga/bulan</label><input type="number" name="harga" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Download (Mbps)</label><input type="number" name="kecepatan_unduh" required></div>
            <div class="form-group"><label>Upload (Mbps)</label><input type="number" name="kecepatan_unggah" required></div>
            <div class="form-group"><label>Urutan</label><input type="number" name="urutan" value="0"></div>
        </div>
        <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" rows="2"></textarea></div>
        <div class="form-group">
            <label>Fitur / Ceklist</label>
            <textarea name="fitur" rows="5" placeholder="Satu fitur per baris"></textarea>
            <p class="text-muted" style="font-size:0.85rem;margin-top:0.35rem">Satu fitur per baris. Upload speed dari field Upload (Mbps).</p>
        </div>
        <button type="submit" class="btn btn-primary">Tambah Paket</button>
    </form>
</div>
@endif

<div class="card">
    <h2>Daftar Paket Internet</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Speed</th>
                    <th>Harga</th>
                    <th>Urutan</th>
                    <th>Status</th>
                    @if($canWrite)
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
            @forelse($packages as $p)
                <tr>
                    <td>{{ $p->nama_paket }}</td>
                    <td>{{ $p->kecepatan_unduh }}/{{ $p->kecepatan_unggah }} Mbps</td>
                    <td>Rp {{ number_format((float) $p->harga, 0, ',', '.') }}</td>
                    <td>{{ $p->urutan }}</td>
                    <td>{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    @if($canWrite)
                        <td>
                            <div class="btn-group btn-group-tight">
                                <button type="button" class="btn btn-sm btn-secondary" data-edit-pkg="{{ $p->paket_internet_id }}">Edit</button>
                                <form method="POST" action="{{ route('admin.packages.destroy', $p->paket_internet_id) }}" style="display:inline" onsubmit="return confirm('Hapus paket?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </div>
                            <script type="application/json" id="pkg-data-{{ $p->paket_internet_id }}">{!! json_encode([
                                'paket_internet_id' => $p->paket_internet_id,
                                'nama_paket' => $p->nama_paket,
                                'slug' => $p->slug,
                                'harga' => $p->harga,
                                'kecepatan_unduh' => $p->kecepatan_unduh,
                                'kecepatan_unggah' => $p->kecepatan_unggah,
                                'urutan' => $p->urutan,
                                'deskripsi' => $p->deskripsi,
                                'aktif' => (bool) $p->aktif,
                                'fitur' => $p->fitur,
                            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) !!}</script>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $canWrite ? 6 : 5 }}" class="text-muted">Belum ada paket</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($canWrite)
<div class="card" id="edit-pkg" style="display:none">
    <h2>Edit Paket</h2>
    <form id="edit-pkg-form" method="POST" action="#">
        @csrf
        @method('PUT')
        <div class="form-row">
            <div class="form-group"><label>Nama</label><input type="text" name="nama_paket" id="pkg-name" required></div>
            <div class="form-group"><label>Slug</label><input type="text" name="slug" id="pkg-slug" required></div>
            <div class="form-group"><label>Harga</label><input type="number" name="harga" id="pkg-price" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Download</label><input type="number" name="kecepatan_unduh" id="pkg-down" required></div>
            <div class="form-group"><label>Upload</label><input type="number" name="kecepatan_unggah" id="pkg-up" required></div>
            <div class="form-group"><label>Urutan</label><input type="number" name="urutan" id="pkg-urutan"></div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif" id="pkg-active">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" id="pkg-desc" rows="2"></textarea></div>
        <div class="form-group"><label>Fitur / Ceklist</label><textarea name="fitur" id="pkg-fitur" rows="5"></textarea></div>
        <div class="form-actions form-actions--inline">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn btn-outline" id="pkg-edit-cancel">Batal</button>
        </div>
    </form>
</div>
@endif

<div class="card" id="paket-premium">
    <h2>Paket Premium (FO &amp; Microwave)</h2>
    <p class="text-muted">Card gelap di bawah carousel paket — tampil terpisah per card di website.</p>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Kapasitas</th>
                    <th>Badge</th>
                    <th>Urutan</th>
                    <th>Status</th>
                    @if($canWrite)
                        <th></th>
                    @endif
                </tr>
            </thead>
            <tbody>
            @forelse($premiums as $prem)
                <tr>
                    <td>
                        <strong>{{ $prem->judul }}</strong>
                        @if($prem->unggulan)
                            <span class="order-status-badge order-status-confirmed">Unggulan</span>
                        @endif
                    </td>
                    <td>{{ $prem->kapasitas_teks }}</td>
                    <td>{{ $prem->badge ?: '-' }}</td>
                    <td>{{ $prem->urutan }}</td>
                    <td>{{ $prem->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    @if($canWrite)
                        <td>
                            <div class="btn-group btn-group-tight">
                                <button type="button" class="btn btn-sm btn-secondary" data-edit-prem="{{ $prem->paket_premium_id }}">Edit</button>
                                <form method="POST" action="{{ route('admin.packages.premium.destroy', $prem->paket_premium_id) }}" style="display:inline" onsubmit="return confirm('Hapus paket premium?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </div>
                            <script type="application/json" id="prem-data-{{ $prem->paket_premium_id }}">{!! json_encode([
                                'paket_premium_id' => $prem->paket_premium_id,
                                'judul' => $prem->judul,
                                'badge' => $prem->badge,
                                'kapasitas_teks' => $prem->kapasitas_teks,
                                'harga_label' => $prem->harga_label,
                                'ikon' => $prem->ikon,
                                'tombol_teks' => $prem->tombol_teks,
                                'tombol_href' => $prem->tombol_href,
                                'urutan' => $prem->urutan,
                                'unggulan' => (bool) $prem->unggulan,
                                'aktif' => (bool) $prem->aktif,
                                'fitur' => $prem->fitur,
                            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) !!}</script>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $canWrite ? 6 : 5 }}" class="text-muted">Belum ada paket premium</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($canWrite)
<div class="card">
    <h2>Tambah Paket Premium</h2>
    <form method="POST" action="{{ route('admin.packages.premium.store') }}">
        @csrf
        <div class="form-row">
            <div class="form-group"><label>Judul</label><input type="text" name="judul" required placeholder="Paket Business"></div>
            <div class="form-group"><label>Badge</label><input type="text" name="badge" placeholder="HIGHEST TIER"></div>
            <div class="form-group"><label>Label Harga</label><input type="text" name="harga_label" value="Harga Call"></div>
        </div>
        <div class="form-group"><label>Teks Kapasitas</label><input type="text" name="kapasitas_teks" required placeholder="Kapasitas 150 Mbps, 200 Mbps, 300 Mbps"></div>
        <div class="form-row">
            <div class="form-group">
                <label>Ikon Fitur</label>
                <select name="ikon">
                    <option value="pin">Pin (lokasi)</option>
                    <option value="crown">Crown (VIP)</option>
                </select>
            </div>
            <div class="form-group"><label>Teks Tombol</label><input type="text" name="tombol_teks" value="Hubungi Kami"></div>
            <div class="form-group"><label>Link Tombol</label><input type="text" name="tombol_href" value="wa:cs" placeholder="wa:cs = WhatsApp CS"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Urutan</label><input type="number" name="urutan" value="0"></div>
            <div class="form-group">
                <label>Unggulan</label>
                <select name="unggulan">
                    <option value="0">Tidak</option>
                    <option value="1">Ya (tombol emas)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Fitur</label><textarea name="fitur" rows="5" placeholder="Satu fitur per baris"></textarea></div>
        <button type="submit" class="btn btn-primary">Tambah Paket Premium</button>
    </form>
</div>

<div class="card" id="edit-premium" style="display:none">
    <h2>Edit Paket Premium</h2>
    <form id="edit-prem-form" method="POST" action="#">
        @csrf
        @method('PUT')
        <div class="form-row">
            <div class="form-group"><label>Judul</label><input type="text" name="judul" id="prem-judul" required></div>
            <div class="form-group"><label>Badge</label><input type="text" name="badge" id="prem-badge"></div>
            <div class="form-group"><label>Label Harga</label><input type="text" name="harga_label" id="prem-harga-label"></div>
        </div>
        <div class="form-group"><label>Teks Kapasitas</label><input type="text" name="kapasitas_teks" id="prem-kapasitas" required></div>
        <div class="form-row">
            <div class="form-group">
                <label>Ikon Fitur</label>
                <select name="ikon" id="prem-ikon">
                    <option value="pin">Pin (lokasi)</option>
                    <option value="crown">Crown (VIP)</option>
                </select>
            </div>
            <div class="form-group"><label>Teks Tombol</label><input type="text" name="tombol_teks" id="prem-tombol"></div>
            <div class="form-group"><label>Link Tombol</label><input type="text" name="tombol_href" id="prem-href"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Urutan</label><input type="number" name="urutan" id="prem-urutan"></div>
            <div class="form-group">
                <label>Unggulan</label>
                <select name="unggulan" id="prem-unggulan">
                    <option value="0">Tidak</option>
                    <option value="1">Ya</option>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="aktif" id="prem-aktif">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Fitur</label><textarea name="fitur" id="prem-fitur" rows="5"></textarea></div>
        <div class="form-actions form-actions--inline">
            <button type="submit" class="btn btn-primary">Simpan Paket Premium</button>
            <button type="button" class="btn btn-outline" id="prem-edit-cancel">Batal</button>
        </div>
    </form>
</div>
@endif
@endsection

@if($canWrite ?? false)
@push('scripts')
<script>
const PKG_UPDATE_BASE = @json(url('admin/packages'));
const PREM_UPDATE_BASE = @json(url('admin/packages/premium'));

function fiturToText(fitur) {
    try {
        if (Array.isArray(fitur)) return fitur.join('\n');
        const items = typeof fitur === 'string' ? JSON.parse(fitur || '[]') : (fitur || []);
        return Array.isArray(items) ? items.join('\n') : (fitur || '');
    } catch (e) {
        return typeof fitur === 'string' ? fitur : '';
    }
}

function editPkg(d) {
    document.getElementById('edit-pkg').style.display = 'block';
    document.getElementById('edit-pkg-form').action = PKG_UPDATE_BASE + '/' + d.paket_internet_id;
    document.getElementById('pkg-name').value = d.nama_paket || '';
    document.getElementById('pkg-slug').value = d.slug || '';
    document.getElementById('pkg-price').value = d.harga || 0;
    document.getElementById('pkg-down').value = d.kecepatan_unduh || 0;
    document.getElementById('pkg-up').value = d.kecepatan_unggah || 0;
    document.getElementById('pkg-urutan').value = d.urutan ?? 0;
    document.getElementById('pkg-desc').value = d.deskripsi || '';
    document.getElementById('pkg-active').value = d.aktif ? '1' : '0';
    document.getElementById('pkg-fitur').value = fiturToText(d.fitur);
    document.getElementById('edit-pkg').scrollIntoView({ behavior: 'smooth' });
}

function editPremium(d) {
    document.getElementById('edit-premium').style.display = 'block';
    document.getElementById('edit-prem-form').action = PREM_UPDATE_BASE + '/' + d.paket_premium_id;
    document.getElementById('prem-judul').value = d.judul || '';
    document.getElementById('prem-badge').value = d.badge || '';
    document.getElementById('prem-kapasitas').value = d.kapasitas_teks || '';
    document.getElementById('prem-harga-label').value = d.harga_label || 'Harga Call';
    document.getElementById('prem-ikon').value = d.ikon || 'pin';
    document.getElementById('prem-tombol').value = d.tombol_teks || '';
    document.getElementById('prem-href').value = d.tombol_href || 'wa:cs';
    document.getElementById('prem-urutan').value = d.urutan ?? 0;
    document.getElementById('prem-unggulan').value = d.unggulan ? '1' : '0';
    document.getElementById('prem-aktif').value = d.aktif ? '1' : '0';
    document.getElementById('prem-fitur').value = fiturToText(d.fitur);
    document.getElementById('edit-premium').scrollIntoView({ behavior: 'smooth' });
}

document.querySelectorAll('[data-edit-pkg]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const el = document.getElementById('pkg-data-' + btn.getAttribute('data-edit-pkg'));
        if (!el) return;
        editPkg(JSON.parse(el.textContent));
    });
});

document.querySelectorAll('[data-edit-prem]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const el = document.getElementById('prem-data-' + btn.getAttribute('data-edit-prem'));
        if (!el) return;
        editPremium(JSON.parse(el.textContent));
    });
});

document.getElementById('pkg-edit-cancel')?.addEventListener('click', function () {
    document.getElementById('edit-pkg').style.display = 'none';
});
document.getElementById('prem-edit-cancel')?.addEventListener('click', function () {
    document.getElementById('edit-premium').style.display = 'none';
});

if (window.location.hash === '#paket-premium') {
    document.getElementById('paket-premium')?.scrollIntoView({ behavior: 'smooth' });
}
</script>
@endpush
@endif
