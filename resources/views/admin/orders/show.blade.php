@extends('admin.layout')
@section('heading', 'Detail Order — '.$order->id_order)
@section('title', 'Detail Order')
@section('subtitle', $order->nama_customer)
@section('content')

@php
    $statusClass = match ($order->status_order) {
        'TERPASANG' => 'order-status-terpasang',
        'CONFIRMED' => 'order-status-confirmed',
        'BATAL' => 'order-status-batal',
        default => 'order-status-proses',
    };
    $ktpUrl = $order->foto_ktp ? route('admin.orders.ktp', $order->order_pemasangan_id) : null;
    $canWrite = \App\Support\HakAksesAdmin::bolehTulis('orders');
@endphp

<p><a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm">← Kembali ke Daftar Order</a></p>

@if($canWrite)
<div class="card">
    <h2>Kelola Order</h2>
    <form method="POST" action="{{ route('admin.orders.update', $order->order_pemasangan_id) }}" enctype="multipart/form-data" class="order-detail-form">
        @csrf @method('PUT')

        <div class="order-detail-meta">
            <span>ID Order: <code>{{ $order->id_order }}</code></span>
            <span>Kapasitas: <strong>{{ $order->kapasitas }}</strong></span>
            <span>Total: <strong>Rp {{ number_format((float) $order->total_tagihan, 0, ',', '.') }}</strong></span>
            <span>Status: <span class="order-status-badge {{ $statusClass }}">{{ $order->status_order }}</span></span>
        </div>

        <h3 class="form-section-title">Data Pelanggan</h3>
        <div class="form-row">
            <div class="form-group">
                <label>Tanggal Masuk</label>
                <input type="date" name="tanggal_masuk" value="{{ optional($order->tanggal_masuk)->format('Y-m-d') }}" required>
            </div>
            <div class="form-group">
                <label>Nama Customer <span class="req">*</span></label>
                <input type="text" name="nama_customer" value="{{ $order->nama_customer }}" required maxlength="100">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>No. Telephone <span class="req">*</span></label>
                <input type="text" name="no_telepon" value="{{ $order->no_telepon }}" required maxlength="30">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="{{ $order->email }}" maxlength="100" placeholder="-">
            </div>
        </div>
        <div class="form-group">
            <label>Alamat Pemasangan <span class="req">*</span></label>
            <textarea name="alamat_pemasangan" rows="3" required maxlength="2000">{{ $order->alamat_pemasangan }}</textarea>
        </div>
        <div class="form-group">
            <label>Link Maps</label>
            <input type="url" name="link_maps" value="{{ $order->link_maps }}" placeholder="https://www.google.com/maps?q=...">
        </div>
        <div class="form-group">
            <label>Foto KTP</label>
            @if($ktpUrl)
                <div class="order-ktp-preview order-ktp-preview-form">
                    <a href="{{ $ktpUrl }}" target="_blank" rel="noopener" class="order-ktp-link">
                        <img src="{{ $ktpUrl }}" alt="Foto KTP" class="order-ktp-img" loading="lazy">
                    </a>
                </div>
            @else
                <p class="text-muted form-hint">Belum ada foto KTP.</p>
            @endif
            <input type="file" name="foto_ktp" accept="image/jpeg,image/png,image/webp">
            <p class="text-muted form-hint">JPG, PNG, atau WebP — maks. 3 MB. Kosongkan jika tidak ingin mengganti.</p>
        </div>

        <h3 class="form-section-title">Info Order</h3>
        <div class="form-row">
            <div class="form-group">
                <label>Status Order</label>
                <select name="status_order">
                    @foreach(['PROSES', 'CONFIRMED', 'TERPASANG', 'BATAL'] as $st)
                        <option value="{{ $st }}" @selected($order->status_order === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Sales/Marketing</label>
                <input type="text" name="sales_marketing" value="{{ $order->sales_marketing }}" placeholder="Isi nama sales/marketing">
            </div>
        </div>
        <div class="form-group">
            <label>Catatan</label>
            <textarea name="catatan" rows="2">{{ $order->catatan }}</textarea>
        </div>

        <h3 class="form-section-title">Data Network</h3>
        <div class="form-row">
            <div class="form-group"><label>BTS / POP</label><input type="text" name="bts_pop" value="{{ $order->bts_pop }}"></div>
            <div class="form-group"><label>ID PEL</label><input type="text" name="id_pel" value="{{ $order->id_pel }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Service</label><input type="text" name="tipe_service" value="{{ $order->tipe_service }}"></div>
            <div class="form-group"><label>User PPPOE</label><input type="text" name="user_pppoe" value="{{ $order->user_pppoe }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Password</label><input type="text" name="password_pppoe" value="{{ $order->password_pppoe }}"></div>
            <div class="form-group"><label>AP</label><input type="text" name="nama_ap" value="{{ $order->nama_ap }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Mode</label><input type="text" name="mode_ap" value="{{ $order->mode_ap }}"></div>
            <div class="form-group"><label>SSID</label><input type="text" name="ssid" value="{{ $order->ssid }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Freq BTS</label><input type="text" name="freq_bts" value="{{ $order->freq_bts }}"></div>
            <div class="form-group"><label>Scan List</label><input type="text" name="scan_list" value="{{ $order->scan_list }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>IP Pelanggan</label><input type="text" name="ip_pelanggan" value="{{ $order->ip_pelanggan }}"></div>
            <div class="form-group"><label>IP Gateway</label><input type="text" name="ip_gateway" value="{{ $order->ip_gateway }}"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Netmask</label><input type="text" name="netmask" value="{{ $order->netmask }}"></div>
            <div class="form-group"><label>Freq CPE</label><input type="text" name="freq_cpe" value="{{ $order->freq_cpe }}"></div>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
    </form>
</div>
@else
<div class="dashboard-grid">
    <div class="card">
        <h2>Data Pelanggan</h2>
        <table class="table">
            <tbody>
                <tr><th>ID Order</th><td><code>{{ $order->id_order }}</code></td></tr>
                <tr><th>Tanggal Masuk</th><td>{{ optional($order->tanggal_masuk)->format('d-M-Y') }}</td></tr>
                <tr><th>Nama Customer</th><td>{{ $order->nama_customer }}</td></tr>
                <tr><th>Alamat Pemasangan</th><td>{!! nl2br(e($order->alamat_pemasangan)) !!}</td></tr>
                <tr><th>No. Telephone</th><td>{{ $order->no_telepon }}</td></tr>
                <tr><th>Email</th><td>{{ $order->email ?: '-' }}</td></tr>
                <tr>
                    <th>Link Maps</th>
                    <td>
                        @if($order->link_maps)
                            <a href="{{ $order->link_maps }}" target="_blank" rel="noopener">{{ $order->link_maps }}</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
                <tr><th>Kapasitas</th><td>{{ $order->kapasitas }}</td></tr>
                <tr><th>Total Tagihan</th><td><strong>Rp {{ number_format((float) $order->total_tagihan, 0, ',', '.') }}</strong></td></tr>
                <tr>
                    <th>Foto KTP</th>
                    <td>
                        @if($ktpUrl)
                            <div class="order-ktp-preview">
                                <a href="{{ $ktpUrl }}" target="_blank" rel="noopener" class="order-ktp-link">
                                    <img src="{{ $ktpUrl }}" alt="Foto KTP" class="order-ktp-img" loading="lazy">
                                </a>
                            </div>
                        @else
                            <span class="text-muted">Belum dilampirkan</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="card">
        <h2>Info Order</h2>
        <table class="table">
            <tbody>
                <tr><th>Status Order</th><td><span class="order-status-badge {{ $statusClass }}">{{ $order->status_order }}</span></td></tr>
                <tr><th>Sales/Marketing</th><td>{{ $order->sales_marketing ?: '-' }}</td></tr>
                <tr><th>Catatan</th><td>{!! nl2br(e($order->catatan ?: '-')) !!}</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card" id="report">
    <div class="card-header-row">
        <h2>Report Order</h2>
        <button type="button" class="btn btn-sm btn-outline" id="copyReportBtn">Salin Report</button>
    </div>
    <pre class="order-report-pre" id="orderReportText">{{ $reportText ?? ($order->report_order ?? '') }}</pre>
</div>

@push('scripts')
<script>
document.getElementById('copyReportBtn')?.addEventListener('click', function () {
    const text = document.getElementById('orderReportText')?.textContent || '';
    navigator.clipboard.writeText(text).then(function () {
        alert('Report disalin ke clipboard.');
    });
});
</script>
@endpush
@endsection
