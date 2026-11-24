@extends('layouts.app')

@section('title', 'Dashboard Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
@endpush

@section('content')
<div class="admin-dashboard">
    <div class="section-head">
        <div><div class="eyebrow">Ringkasan toko</div><h1 style="margin:5px 0 0;font-size:32px">Dashboard admin</h1><p class="muted" style="margin:4px 0 0">Halo, {{ auth()->user()->name }}. Berikut kondisi toko bulan ini.</p></div>
        <span class="badge">{{ $pendingOrders }} pesanan menunggu</span>
    </div>

    <section class="stats">
        <article class="card"><div class="card-label">Total penjualan</div><div class="card-value">Rp{{ number_format((float) $totalSales, 0, ',', '.') }}</div><div class="card-note">Akumulasi pesanan selesai</div></article>
        <article class="card"><div class="card-label">Total pesanan</div><div class="card-value">{{ number_format($totalOrders, 0, ',', '.') }}</div><div class="card-note">Semua status pesanan</div></article>
        <article class="card"><div class="card-label">Pesanan diproses</div><div class="card-value">{{ number_format($orderStatusCounts->get('processing', 0), 0, ',', '.') }}</div><div class="card-note">Sedang disiapkan</div></article>
        <article class="card"><div class="card-label">Bukti e-wallet perlu dicek</div><div class="card-value">{{ number_format($paymentProofsToReview, 0, ',', '.') }}</div><div class="card-note">DANA dan GoPay</div></article>
        <article class="card"><div class="card-label">Pemasukan bulan ini</div><div class="card-value">Rp{{ number_format((float) $income, 0, ',', '.') }}</div><div class="card-note">Pesanan selesai + pemasukan manual</div></article>
        <article class="card"><div class="card-label">Pengeluaran bulan ini</div><div class="card-value">Rp{{ number_format((float) $expenses, 0, ',', '.') }}</div><div class="card-note">Dari catatan arus kas</div></article>
        <article class="card"><div class="card-label">Selisih bulan ini</div><div class="card-value">Rp{{ number_format((float) $net, 0, ',', '.') }}</div><div class="card-note">Pemasukan dikurangi pengeluaran</div></article>
        <article class="card"><div class="card-label">Persentase terjual</div><div class="card-value">{{ number_format($salesRate, 1, ',', '.') }}%</div><div class="card-note">Unit terjual dibanding stok + terjual</div></article>
    </section>

    <section class="panel">
        <div class="panel-head"><div><h2>Persediaan produk</h2><div class="muted small">Perbarui stok yang tersedia untuk dipesan.</div></div></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Produk</th><th>Harga</th><th>Stok saat ini</th><th>Terjual</th><th>Persentase terjual</th><th>Perbarui stok</th></tr></thead>
            <tbody>
            @forelse ($products as $product)
                @php($productRate = $product->sold_quantity + $product->stock > 0 ? round($product->sold_quantity / ($product->sold_quantity + $product->stock) * 100, 1) : 0)
                <tr>
                    <td><strong>{{ $product->name }}</strong></td><td>Rp{{ number_format((float) $product->price, 0, ',', '.') }}</td><td>{{ $product->stock }}</td><td>{{ $product->sold_quantity }}</td><td>{{ number_format($productRate, 1, ',', '.') }}%</td>
                    <td><form class="row" method="POST" action="{{ route('admin.products.stock', $product) }}">@csrf @method('PATCH')<input class="input" style="width:95px" type="number" name="stock" min="0" max="1000000" value="{{ $product->stock }}" aria-label="Stok {{ $product->name }}" required><button class="btn btn-sm" type="submit">Simpan</button></form></td>
                </tr>
            @empty<tr><td colspan="6" class="muted">Belum ada produk.</td></tr>@endforelse
            </tbody>
        </table></div>
    </section>

    <div class="split" style="align-items:start">
        <section class="panel">
            <div class="panel-head"><div><h2>Catat arus kas</h2><div class="muted small">Tambahkan pemasukan atau pengeluaran toko.</div></div></div>
            <form method="POST" action="{{ route('admin.cash-flows.store') }}">@csrf
                <div class="field"><label for="type">Jenis transaksi</label><select id="type" name="type" required><option value="income">Pemasukan</option><option value="expense">Pengeluaran</option></select></div>
                <div class="field"><label for="amount">Nominal (Rp)</label><input class="input" id="amount" name="amount" type="number" min="1" step="1" max="9999999999" required></div>
                <div class="field"><label for="description">Keterangan</label><input class="input" id="description" name="description" maxlength="255" required placeholder="Contoh: Belanja bahan baku"></div>
                <button class="btn" type="submit">Simpan transaksi</button>
            </form>
        </section>
        <section class="panel">
            <div class="panel-head"><div><h2>Transaksi terbaru</h2><div class="muted small">Pemasukan pesanan dicatat di bagian pesanan selesai.</div></div></div>
            @forelse ($cashFlows as $flow)
                <div class="row" style="justify-content:space-between;border-bottom:1px solid #f0e9e2;padding:11px 0">
                    <div><strong>{{ $flow->description }}</strong><div class="muted small">{{ $flow->created_at->format('d M Y') }} · {{ $flow->user?->name ?? 'Admin' }}</div></div>
                    <strong style="color:{{ $flow->type === 'income' ? '#3d7750' : '#a64135' }}">{{ $flow->type === 'income' ? '+' : '−' }}Rp{{ number_format((float) $flow->amount, 0, ',', '.') }}</strong>
                </div>
            @empty<p class="muted small">Belum ada transaksi manual.</p>@endforelse
        </section>
    </div>

    <section class="panel">
        <div class="panel-head">
            <div><h2>Status pembelian</h2><div class="muted small">Cari pesanan, periksa bukti pembayaran, dan perbarui statusnya.</div></div>
            <span class="badge">{{ $pendingOrders }} menunggu</span>
        </div>
        <form class="split" method="GET" action="{{ route('admin.dashboard') }}" style="align-items:end;margin-bottom:18px">
            <div class="field" style="margin:0">
                <label for="order-search">Cari nama, kode pesanan, atau nomor telepon</label>
                <input class="input" id="order-search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Contoh: TADA-...">
            </div>
            <div class="row" style="align-items:end">
                <div class="field" style="flex:1;margin:0">
                    <label for="order-status-filter">Filter status pesanan</label>
                    <select id="order-status-filter" name="status">
                        <option value="">Semua status</option>
                        @foreach (['pending' => 'Menunggu', 'processing' => 'Diproses', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }} ({{ $orderStatusCounts->get($value, 0) }})</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-sm" type="submit">Terapkan</button>
                @if (! empty($filters['q']) || ! empty($filters['status']))
                    <a class="btn btn-light btn-sm" href="{{ route('admin.dashboard') }}">Reset</a>
                @endif
            </div>
        </form>
        @forelse ($orders as $order)
            <article class="order-card">
                <div class="order-title">
                    <div>
                        <strong>Pesanan #{{ $order->id }} · {{ $order->customer_name }}</strong>
                        <div class="muted small">{{ $order->order_code }} · {{ $order->created_at->format('d M Y, H:i') }}</div>
                        <div class="muted small">{{ $order->customer_phone }}@if ($order->customer_email) · {{ $order->customer_email }}@endif</div>
                        @if ($order->customer_address)<div class="muted small">{{ $order->customer_address }}</div>@endif
                        <div class="muted small">
                            Pembayaran: {{ ['cash' => 'Cash', 'dana' => 'DANA', 'gopay' => 'GoPay'][$order->payment_method] ?? $order->payment_method }}
                            · {{ ['pending' => in_array($order->payment_method, ['dana', 'gopay'], true) ? 'Menunggu verifikasi' : 'Belum dibayar', 'paid' => 'Lunas', 'rejected' => 'Bukti ditolak'][$order->payment_status ?? 'pending'] ?? $order->payment_status }}
                        </div>
                        @if ($order->payment_proof_path)
                            <a class="btn btn-light btn-sm" href="{{ route('admin.orders.payment-proof', $order) }}">Unduh bukti pembayaran</a>
                        @elseif (in_array($order->payment_method, ['dana', 'gopay'], true))
                            <div class="muted small">Bukti pembayaran belum tersedia.</div>
                        @endif
                    </div>
                    <span class="badge status-{{ $order->status }}">{{ ['pending' => 'Menunggu', 'processing' => 'Diproses', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$order->status] }}</span>
                </div>
                <div class="order-items">@foreach ($order->items as $item){{ $item->product_name }}@if ($item->product_size) ({{ $item->product_size }})@endif × {{ $item->quantity }}@if (! $loop->last) · @endif @endforeach · <strong>Rp{{ number_format((float) $order->total, 0, ',', '.') }}</strong></div>
                <form method="POST" action="{{ route('admin.orders.update', $order) }}">@csrf @method('PATCH')
                    <div class="split">
                        <div class="field"><label for="status-{{ $order->id }}">Status</label><select id="status-{{ $order->id }}" name="status" @disabled(in_array($order->status, ['completed', 'cancelled'], true))>
                            @foreach (['pending' => 'Menunggu', 'processing' => 'Diproses', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
                                <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>@if (in_array($order->status, ['completed', 'cancelled'], true))<input type="hidden" name="status" value="{{ $order->status }}">@endif</div>
                        <div class="field"><label for="payment-status-{{ $order->id }}">Status pembayaran</label><select id="payment-status-{{ $order->id }}" name="payment_status">
                            @foreach (['pending' => 'Menunggu pembayaran/verifikasi', 'paid' => 'Lunas / bukti valid', 'rejected' => 'Bukti ditolak'] as $value => $label)
                                <option value="{{ $value }}" @selected(($order->payment_status ?? 'pending') === $value)>{{ $label }}</option>
                            @endforeach
                        </select></div>
                        <div class="field"><label for="note-{{ $order->id }}">Keterangan untuk pelanggan</label><input class="input" id="note-{{ $order->id }}" name="admin_note" maxlength="1000" value="{{ $order->admin_note }}" placeholder="Contoh: Pesanan sedang disiapkan"></div>
                    </div>
                    <button class="btn btn-sm" type="submit">Simpan perubahan</button>
                </form>
            </article>
        @empty<div class="empty"><div class="emoji">🧾</div><p class="muted">Belum ada pesanan masuk.</p></div>@endforelse
        @if ($orders->hasPages())
            <div style="margin-top:18px">{{ $orders->links() }}</div>
        @endif
    </section>
</div>
@endsection
