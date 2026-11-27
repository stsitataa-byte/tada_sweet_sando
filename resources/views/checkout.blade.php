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
<<<<<<< HEAD
                        <dt>Kode pesanan</dt><dd>{{ $order['order_code'] }}</dd>
                        <dt>Nama</dt><dd>{{ $order['name'] }}</dd>
                        <dt>Telepon</dt><dd>{{ $order['phone'] }}</dd>
                        <dt>Metode pembayaran</dt>
                        <dd>{{ ['cash' => 'Cash', 'dana' => 'DANA', 'gopay' => 'GoPay'][$order['payment_method']] }}</dd>
                        @if(in_array($order['payment_method'], ['dana', 'gopay'], true))
                            <dt>Nomor tujuan</dt><dd>{{ config('sando.payment.ewallet_number') }}</dd>
                        @endif
                        @if(! empty($order['notes']))<dt>Catatan</dt><dd>{{ $order['notes'] }}</dd>@endif
                    </dl>

                    <div class="checkout__info">
                        <b>Pesanan sudah tercatat.</b>
                        @if(in_array($order['payment_method'], ['dana', 'gopay'], true))
                            <p>Bukti pembayaran sudah diterima dan menunggu verifikasi admin.</p>
                        @else
                            <p>Pesanan menunggu konfirmasi admin. Pembayaran dilakukan secara cash.</p>
                        @endif
=======
                        <dt>Kode pesanan</dt><dd>{{ $order->order_code }}</dd>
                        <dt>Nama</dt><dd>{{ $order->customer_name }}</dd>
                        <dt>Telepon</dt><dd>{{ $order->customer_phone }}</dd>
                        <dt>Alamat</dt><dd>{{ $order->customer_address }}</dd>
                        @if($order->notes)<dt>Catatan</dt><dd>{{ $order->notes }}</dd>@endif
                    </dl>

                    <div class="checkout__info">
                        <b>Pesanan berhasil dicatat.</b>
                        <p>Status pesanan: menunggu konfirmasi. Metode pembayaran COD; belum ada pembayaran yang diproses.</p>
>>>>>>> 389d3bf56eb2bf676795f7cd5c83f38739900829
                        @if($waUrl)
                            <a class="btn btn--pink" href="{{ $waUrl }}" target="_blank" rel="noopener">Konfirmasi pesanan melalui WhatsApp</a>
                        @else
                            <p class="muted">Pesanan tersimpan dan dapat diproses oleh toko. Nomor WhatsApp toko belum diatur.</p>
                        @endif
                        <a class="btn btn--ghost" href="{{ route('home') }}">Kembali ke toko</a>
                    </div>
                @else
                    <h2>Data pemesan</h2>
                    <form method="POST" action="{{ route('checkout.store') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        <label for="name">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', auth()->check() ? auth()->user()->name : '') }}" required>
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror

                        <label for="phone">Nomor telepon</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required>
                        @error('phone')<p class="field-error">{{ $message }}</p>@enderror

                        <label for="payment_method">Metode pembayaran</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                            <option value="dana" @selected(old('payment_method') === 'dana')>DANA</option>
                            <option value="gopay" @selected(old('payment_method') === 'gopay')>GoPay</option>
                        </select>
                        @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror

                        <div id="ewallet-payment-info" class="checkout__info" hidden>
                            <b>Transfer ke nomor {{ config('sando.payment.ewallet_number') }}</b>
                            <p>Gunakan nomor tersebut untuk pembayaran DANA atau GoPay, lalu unggah bukti transfer.</p>
                        </div>

                        <div id="payment-proof-field" class="field" hidden>
                            <label for="payment_proof">Bukti pembayaran</label>
                            <input id="payment_proof" name="payment_proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                            <small class="muted">JPG, PNG, WebP, atau PDF; maksimal 5 MB.</small>
                            @error('payment_proof')<p class="field-error">{{ $message }}</p>@enderror
                        </div>

                        <label for="notes">Catatan (opsional)</label>
                        <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                        @error('notes')<p class="field-error">{{ $message }}</p>@enderror

<<<<<<< HEAD
                        <button class="btn btn--pink btn--block" type="submit">Lihat ringkasan pesanan</button>
                        <p class="muted">Pembayaran DANA dan GoPay menunggu verifikasi bukti oleh admin.</p>
=======
                        <label for="payment_method">Metode pembayaran</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="COD" @selected(old('payment_method', 'COD') === 'COD')>COD (bayar setelah pesanan dikonfirmasi)</option>
                        </select>
                        @error('payment_method')<p class="field-error">{{ $message }}</p>@enderror

                        <button class="btn btn--pink btn--block" type="submit">Buat pesanan</button>
                        <p class="muted">Pesanan akan disimpan dengan status menunggu. Tidak ada pembayaran yang dilakukan di halaman ini.</p>
>>>>>>> 389d3bf56eb2bf676795f7cd5c83f38739900829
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

@push('scripts')
    <script>
        (function () {
            var method = document.getElementById('payment_method');
            var proofField = document.getElementById('payment-proof-field');
            var proofInput = document.getElementById('payment_proof');
            var ewalletInfo = document.getElementById('ewallet-payment-info');
            if (!method || !proofField || !proofInput || !ewalletInfo) return;

            function updatePaymentFields() {
                var requiresProof = method.value === 'dana' || method.value === 'gopay';
                proofField.hidden = !requiresProof;
                ewalletInfo.hidden = !requiresProof;
                proofInput.required = requiresProof;
                if (!requiresProof) proofInput.value = '';
            }

            method.addEventListener('change', updatePaymentFields);
            updatePaymentFields();
        })();
    </script>
@endpush