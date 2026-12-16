@extends('admin.layout')
@section('heading', 'Pesan Kontak')
@section('title', 'Kontak')
@section('subtitle', 'Form kontak dari website — ' . number_format($baruCount ?? 0) . ' pesan baru')
@section('content')

@php
$statusClass = fn (string $status) => match ($status) {
    'selesai' => 'order-status-terpasang',
    'dibaca' => 'order-status-confirmed',
    default => 'order-status-proses',
};
$statusLabel = fn (string $status) => match ($status) {
    'selesai' => 'Selesai',
    'dibaca' => 'Dibaca',
    default => 'Baru',
};
@endphp

<div class="card">
    <h2>Daftar Pesan</h2>
    @if($messages->isEmpty())
        <p class="text-muted">Belum ada pesan. Pesan dari form <strong>Kontak</strong> di website akan muncul di sini.</p>
    @else
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Pesan</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($messages as $i => $row)
                    @php
                        $no = $messages->firstItem() + $i;
                        $preview = mb_strlen($row->pesan) > 60
                            ? mb_substr($row->pesan, 0, 60) . '…'
                            : $row->pesan;
                    @endphp
                    <tr class="{{ $row->status === 'baru' ? 'row-highlight' : '' }}">
                        <td>{{ $no }}</td>
                        <td>{{ optional($row->dibuat_pada)->format('d/m/y H:i') }}</td>
                        <td><strong>{{ $row->nama }}</strong></td>
                        <td><a href="mailto:{{ $row->email }}">{{ $row->email }}</a></td>
                        <td>{{ $preview }}</td>
                        <td>
                            <span class="order-status-badge {{ $statusClass($row->status) }}">
                                {{ $statusLabel($row->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.contacts.show', $row->pesan_kontak_id) }}" class="btn btn-sm btn-secondary">Baca</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem">{{ $messages->links() }}</div>
    @endif
</div>
@endsection
