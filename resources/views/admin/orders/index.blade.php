@extends('admin.layout')
@section('heading', 'Order Pemasangan')
@section('title', 'Order')
@section('subtitle', $canWrite ? 'Kelola order baru — status, sales, report & export Excel' : 'Pantau order pemasangan')
@section('content')

<div class="card card-order-list">
    <div class="card-header-row">
        <div>
            <h2>Daftar Order</h2>
            <p class="text-muted">Total: {{ number_format($orders->total()) }} order · detail lengkap di halaman Detail</p>
        </div>
        <a href="{{ route('admin.orders.export') }}" class="btn btn-primary btn-sm">⬇ Download Excel</a>
    </div>

    <div class="table-wrap">
        <table class="table order-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Telepon</th>
                    <th>Paket</th>
                    <th>Status</th>
                    <th>Sales</th>
                    <th>Kelola</th>
                </tr>
            </thead>
            <tbody>
            @forelse($orders as $o)
                <tr>
                    <td class="order-cell-no">{{ $orders->firstItem() + $loop->index }}</td>
                    <td class="order-cell-date">{{ optional($o->tanggal_masuk)->format('d/m/y') }}</td>
                    <td class="order-cell-customer">
                        <span class="order-cell-name">{{ $o->nama_customer }}</span>
                    </td>
                    <td class="order-cell-phone">{{ $o->no_telepon }}</td>
                    <td class="order-cell-paket">
                        <div class="order-cell-stack">
                            <span class="order-cell-name">{{ $o->kapasitas }}</span>
                            <span class="order-cell-sub">Rp {{ number_format((float) $o->total_tagihan, 0, ',', '.') }}</span>
                        </div>
                    </td>
                    @if($canWrite)
                    <td class="order-inline-cell">
                        <form method="POST" action="{{ route('admin.orders.quick', $o->order_pemasangan_id) }}" class="order-inline-form">
                            @csrf @method('PUT')
                            <input type="hidden" name="p" value="{{ $orders->currentPage() }}">
                            <input type="hidden" name="sales_marketing" value="{{ $o->sales_marketing }}">
                            <select name="status_order" class="order-inline-select">
                                @foreach(['PROSES', 'CONFIRMED', 'TERPASANG', 'BATAL'] as $st)
                                    <option value="{{ $st }}" @selected($o->status_order === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-xs btn-success" title="Simpan status">✓</button>
                        </form>
                    </td>
                    <td class="order-inline-cell">
                        <form method="POST" action="{{ route('admin.orders.quick', $o->order_pemasangan_id) }}" class="order-inline-form">
                            @csrf @method('PUT')
                            <input type="hidden" name="p" value="{{ $orders->currentPage() }}">
                            <input type="hidden" name="status_order" value="{{ $o->status_order }}">
                            <input type="text" name="sales_marketing" value="{{ $o->sales_marketing }}" class="order-inline-input" placeholder="-">
                            <button type="submit" class="btn btn-xs btn-success" title="Simpan sales">✓</button>
                        </form>
                    </td>
                    @else
                    <td>
                        @php
                            $stClass = match ($o->status_order) {
                                'TERPASANG' => 'order-status-terpasang',
                                'CONFIRMED' => 'order-status-confirmed',
                                'BATAL' => 'order-status-batal',
                                default => 'order-status-proses',
                            };
                        @endphp
                        <span class="order-status-badge {{ $stClass }}">{{ $o->status_order }}</span>
                    </td>
                    <td>{{ $o->sales_marketing ?: '-' }}</td>
                    @endif
                    <td class="order-cell-action">
                        <div style="display: flex; gap: 0.5rem; align-items: center; justify-content: center; flex-wrap: nowrap; white-space: nowrap;">
                            <a href="{{ route('admin.orders.show', $o->order_pemasangan_id) }}" class="btn btn-sm btn-secondary">Detail</a>
                            @if($canWrite)
                            <form method="POST" action="{{ route('admin.orders.destroy', $o->order_pemasangan_id) }}" onsubmit="return confirm('Yakin ingin menghapus order pemasangan ini? Data tidak dapat dikembalikan.');" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm" style="background-color: #fef2f2; border: 1px solid #fca5a5; color: #dc2626;" title="Hapus order">Hapus</button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr class="order-empty-row">
                    <td colspan="8" class="text-muted">Belum ada data order. Isi form di website via tombol <strong>Pilih Paket Ini</strong>.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
        <div style="margin-top:1rem">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
