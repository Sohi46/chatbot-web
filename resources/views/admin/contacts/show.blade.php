@extends('admin.layout')
@section('heading', 'Detail Pesan Kontak')
@section('title', 'Kontak')
@section('subtitle', $msg->nama)
@section('content')

@php
$statusClass = match ($msg->status) {
    'selesai' => 'order-status-terpasang',
    'dibaca' => 'order-status-confirmed',
    default => 'order-status-proses',
};
$statusLabel = match ($msg->status) {
    'selesai' => 'Selesai',
    'dibaca' => 'Dibaca',
    default => 'Baru',
};
@endphp

<p><a href="{{ route('admin.contacts.index') }}" class="btn btn-outline btn-sm">← Kembali ke Daftar Pesan</a></p>

<div class="dashboard-grid">
    <div class="card">
        <h2>Isi Pesan</h2>
        <table class="table">
            <tbody>
                <tr><th>Tanggal</th><td>{{ optional($msg->dibuat_pada)->format('d-M-Y H:i') }}</td></tr>
                <tr><th>Nama</th><td>{{ $msg->nama }}</td></tr>
                <tr><th>Email</th><td><a href="mailto:{{ $msg->email }}">{{ $msg->email }}</a></td></tr>
                <tr><th>Status</th><td>
                    <span class="order-status-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                </td></tr>
                <tr><th>IP</th><td>{{ $msg->alamat_ip ?: '-' }}</td></tr>
            </tbody>
        </table>
        <div class="kontak-admin-pesan">
            <h3>Pesan</h3>
            <div class="kontak-admin-pesan-body">{!! nl2br(e($msg->pesan)) !!}</div>
        </div>
        <p style="margin-top:1rem">
            <a href="mailto:{{ $msg->email }}?subject=Re: Pesan ke Teleport.Net" class="btn btn-primary btn-sm">Balas via Email</a>
        </p>
    </div>

    @if($canWrite)
    <div class="card">
        <h2>Kelola</h2>
        <form method="POST" action="{{ route('admin.contacts.status', $msg->pesan_kontak_id) }}">
            @csrf @method('PUT')
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="baru" @selected($msg->status === 'baru')>Baru</option>
                    <option value="dibaca" @selected($msg->status === 'dibaca')>Dibaca</option>
                    <option value="selesai" @selected($msg->status === 'selesai')>Selesai</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Status</button>
        </form>

        <form method="POST" action="{{ route('admin.contacts.destroy', $msg->pesan_kontak_id) }}" style="margin-top:1.25rem" onsubmit="return confirm('Hapus pesan ini?')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">Hapus Pesan</button>
        </form>
    </div>
    @endif
</div>
@endsection
