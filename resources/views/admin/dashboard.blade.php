@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<h1>Dashboard Admin</h1>

<div class="card" style="margin-bottom: 20px;">
    <h3>Ringkasan Toko</h3>
    <p>Total Produk: <strong>{{ $productCount }}</strong></p>
    <p>Stok Menipis (<= 5): <strong>{{ $lowStockCount }}</strong></p>
    <p>Pesanan Pending: <strong>{{ $pendingOrderCount }}</strong></p>
    <p>Penjualan Hari Ini: <strong>Rp{{ number_format($todaySales, 2, ',', '.') }}</strong></p>
</div>

<h2>Pesanan Terbaru</h2>
<div class="table-scroll">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>Tanggal</th>
                <th>Total</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($latestOrders as $order)
            <tr>
                <td>{{ $order->code }}</td>
                <td>{{ $order->user->name ?? '-' }}</td>
                <td>{{ $order->ordered_at->format('d-m-Y H:i') }}</td>
                <td>Rp{{ number_format($order->grand_total, 2, ',', '.') }}</td>
                <td>{{ strtoupper($order->status) }}</td>
                <td>
                    <a href="{{ route('admin.orders.show', $order) }}">Detail</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" style="text-align: center;">Belum ada pesanan terbaru.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection