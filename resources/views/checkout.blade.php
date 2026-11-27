@extends('layouts.app')

@section('title', 'Checkout | TADA SWEETSANDO')

@section('content')
<section class="checkout">
    <h1 class="display-title display-title--checkout">{{ $confirmed ? 'RINGKASAN PESANAN' : 'CHECKOUT' }}</h1>

    @if(empty($cart['items']) && ! $confirmed)
        <div class="checkout__empty">
            <p>Keranjang masih kosong.</p>
            <a class="btn btn--pink" href="{{ route('shop') }}">Mulai belanja</a>
        </div>
    @else
        <div class="checkout__grid">

            {{-- FORM / DATA PEMESAN --}}
            <div class="checkout__form">
                @if($confirmed)
                    <h2>Data pemesan</h2>
                    <dl>
                        <dt>Kode pesanan</dt><dd>{{ $order->order_code }}</dd>
                        <dt>Nama</dt><dd>{{ $order->customer_name }}</dd>
                        <dt>Telepon</dt><dd>{{ $order->customer_phone }}</dd>
                        <dt>Alamat</dt><dd>{{ $order->customer_address }}</dd>
                        @if($order->notes)<dt>Catatan</dt><dd>{{ $order->notes }}</dd>@endif
                    </dl>

                    <div class="checkout__info">
                        <b>Pesanan berhasil dicatat.</b>
                        <p>Status pesanan: menunggu konfirmasi. Metode pembayaran COD; belum ada pembayaran yang diproses.</p>
                        @if($waUrl)
                            <a class="btn btn--pink" href="{{ $waUrl }}" target="_blank" rel="noopener">Konfirmasi pesanan melalui WhatsApp</a>
                        @else
                            <p class="muted">Pesanan tersimpan dan dapat diproses oleh toko. Nomor WhatsApp toko belum diatur.</p>
                        @endif
                        <a class="btn btn--ghost" href="{{ route('home') }}">Kembali ke toko</a>
                    </div>
                @else
                    <h2>Data pemesan</h2>
                    <form method="POST" action="{{ route('checkout.store') }}" novalidate>
                        @csrf
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', auth()->check() ? auth()->user()->name : '') }}" required>
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror

                        <label for="phone">Nomor telepon</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required>
                        @error('phone')<p class="field-error">{{ $message }}</p>@enderror

                        <label for="address">Alamat</label>
                        <textarea id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
                        @error('address')<p class="field-error">{{ $message }}</p>@enderror

                        <label for="notes">Catatan (opsional)</label>
                        <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                        @error('notes')<p class="field-error">{{ $message }}</p>@enderror

                        <label for="payment_method">Metode pembayaran</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="COD" @selected(old('payment_method', 'COD') === 'COD')>COD (bayar setelah pesanan dikonfirmasi)</option>
                        </select>
                        @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror

                        <button class="btn btn--pink btn--block" type="submit">Buat pesanan</button>
                        <p class="muted">Pesanan akan disimpan dengan status menunggu. Tidak ada pembayaran yang dilakukan di halaman ini.</p>
                    </form>
                @endif
            </div>

            {{-- RINGKASAN KERANJANG (dari session, dihitung server) --}}
            <div class="checkout__summary">
                <h2>Pesanan Anda</h2>
                @if($confirmed)
                    @foreach($order->items as $item)
                        <div class="sum-row">
                            <div class="sum-row__info">
                                <b>{{ $item->product_name }}</b>
                                <span>Jumlah: {{ $item->quantity }}</span>
                            </div>
                            <b>Rp{{ number_format((float) $item->subtotal, 0, ',', '.') }}</b>
                        </div>
                    @endforeach
                    <div class="sum-total"><span>Total</span><b>Rp{{ number_format((float) $order->total, 0, ',', '.') }}</b></div>
                @else
                    @foreach($cart['items'] as $item)
                        <div class="sum-row">
                            <div class="sum-row__thumb" style="background: {{ $item['color'] }}">
                                @if($item['image_url'])<img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}">@endif
                            </div>
                            <div class="sum-row__info">
                                <b>{{ $item['name'] }}</b>
                                <span>{{ $item['size_label'] }} &times; {{ $item['qty'] }}</span>
                            </div>
                            <b>{{ $item['subtotal_text'] }}</b>
                        </div>
                    @endforeach
                    <div class="sum-total"><span>Total</span><b>{{ $cart['total_text'] }}</b></div>
                @endif
                @if(! $confirmed)
                    <button type="button" class="btn btn--ghost btn--block" data-cart-open>Ubah isi keranjang</button>
                @endif
            </div>

        </div>
    @endif
</section>
@endsection