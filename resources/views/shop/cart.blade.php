@extends('layouts.app')

@section('title', 'Keranjang | TADA SWEETSANDO')

@section('content')
<section class="checkout">
    <h1 class="display-title display-title--checkout">KERANJANG</h1>

    @if(empty($cart['items']))
        <div class="checkout__empty">
            <p>Keranjang masih kosong.</p>
            <a class="btn btn--pink" href="{{ route('shop') }}">Mulai belanja</a>
        </div>
    @else
        <div class="checkout__grid">
            <div class="checkout__summary">
                <h2>Pesanan Anda</h2>
                @foreach($cart['items'] as $item)
                    <div class="sum-row">
                        <div class="sum-row__thumb" style="background: {{ $item['color'] }}">
                            @if($item['image_url'])<img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}">@endif
                        </div>
                        <div class="sum-row__info">
                            <b>{{ $item['name'] }}</b>
                            <span>{{ $item['size_label'] }} &times; {{ $item['qty'] }}</span>
                            <span>{{ $item['unit_text'] }}</span>
                        </div>
                        <div>
                            <b>{{ $item['subtotal_text'] }}</b>
                            <div class="actions">
                                <form method="POST" action="{{ route('cart.update.key') }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="key" value="{{ $item['key'] }}">
                                    <label class="sr-only" for="qty-{{ $loop->index }}">Jumlah {{ $item['name'] }} {{ $item['size_label'] }}</label>
                                    <input id="qty-{{ $loop->index }}" name="qty" type="number" min="0" max="99" value="{{ $item['qty'] }}">
                                    <button class="btn btn--ghost" type="submit">Ubah</button>
                                </form>
                                <form method="POST" action="{{ route('cart.remove') }}">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="key" value="{{ $item['key'] }}">
                                    <button class="btn btn--ghost" type="submit">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="sum-total"><span>Total</span><b>{{ $cart['total_text'] }}</b></div>
            </div>
            <div class="checkout__form">
                <h2>Lanjutkan pesanan</h2>
                <p>Periksa kembali pilihan dan jumlah produk sebelum checkout.</p>
                <a class="btn btn--pink btn--block" href="{{ route('checkout') }}">Lanjut ke checkout</a>
                <a class="btn btn--ghost btn--block" href="{{ route('shop') }}">Lanjut belanja</a>
            </div>
        </div>
    @endif
</section>
@endsection
