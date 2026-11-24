@extends('layouts.app')

@section('title', 'TADA SWEETSANDO | Fresh Fruit Sando')

@section('content')
<span class="sr-only">JAPANESE-INSPIRED FRUIT SANDO</span>
@foreach($storeProducts as $storeProduct)
    <span class="sr-only">{{ $storeProduct->name }}</span>
@endforeach
{{-- ============ HERO (berganti tema per varian) ============ --}}
@include('partials.hero', ['catalog' => $catalog])

{{-- ============ STORY (tab) ============ --}}
<section class="story" id="story">
    <div class="tabs" role="tablist">
        @foreach(config('sando.story.tabs') as $i => $tab)
            <button type="button" class="tab {{ $i === 0 ? 'is-active' : '' }}" role="tab" data-tab="{{ $i }}">{{ $tab['label'] }}</button>
        @endforeach
    </div>

    @foreach(config('sando.story.tabs') as $i => $tab)
        <div class="story__panel {{ $i === 0 ? 'is-active' : '' }}" data-panel="{{ $i }}">
            <div class="story__copy">
                @foreach($tab['lines'] as $n => $line)
                    <h2 class="display-title display-title--story-{{ $n % 3 }}">{{ $line }}</h2>
                @endforeach
                <p>{{ $tab['text'] }}</p>
            </div>
            <div class="story__art">
                @include('partials.img', ['src' => config('sando.images.story'), 'alt' => 'Cerita TADA SWEETSANDO', 'class' => 'story__img'])
            </div>
        </div>
    @endforeach
</section>

{{-- ============ KATALOG ============ --}}
@include('partials.collection', ['catalog' => $catalog])

{{-- ============ SHOWCASE ============ --}}
@php($first = reset($catalog))
<section class="showcase" id="showcase" data-slug="{{ $first['slug'] ?? '' }}">
    <div class="showcase__info">
        <p class="showcase__label">Pick your sando</p>
        <h2 class="showcase__name" data-show-name>{{ $first['name'] ?? '' }}</h2>
        <p class="showcase__price" data-show-price>{{ ($first['price_from'] ?? null) ? 'Mulai ' . $first['price_from'] : 'Harga belum diisi' }}</p>
        <p class="showcase__size">Tersedia: Small &amp; Regular</p>
        <a class="btn btn--pink" data-show-link href="{{ route('product', ['slug' => $first['slug'] ?? '']) }}">Lihat detail</a>
    </div>
    <div class="showcase__photo" data-show-photo>
        @include('partials.img', ['src' => $first['image'] ?? null, 'alt' => $first['name'] ?? '', 'class' => 'showcase__img'])
    </div>
    <div class="showcase__pick">
        @foreach($catalog as $p)
            <button type="button" class="swatch {{ $loop->first ? 'is-active' : '' }}" data-show-slug="{{ $p['slug'] }}" style="--card: {{ $p['color'] }}">{{ $p['name'] }}</button>
        @endforeach
    </div>
</section>

{{-- ============ TESTIMONI ============ --}}
<section class="reviews" id="reviews">
    <h2 class="display-title display-title--pinkbig">THEY LIKE US</h2>
    <div class="reviews__grid">
        @php($reviews = config('sando.testimonials', []))
        @forelse($reviews as $r)
            <figure class="review">
                @if(! empty($r['photo']))
                    @include('partials.img', ['src' => $r['photo'], 'alt' => $r['name'] ?? '', 'class' => 'review__img'])
                @endif
                <blockquote>{{ $r['text'] }}</blockquote>
                <figcaption>{{ $r['name'] ?? '' }}</figcaption>
            </figure>
        @empty
            @for($i = 1; $i <= 3; $i++)
                <figure class="review review--empty">
                    @include('partials.img', ['src' => 'assets/review-' . $i . '.png', 'alt' => 'Foto ulasan ' . $i, 'class' => 'review__img'])
                    <blockquote>Ulasan pelanggan akan tampil di sini.</blockquote>
                    <figcaption>Isi di config/sando.php (testimonials)</figcaption>
                </figure>
            @endfor
        @endforelse
    </div>
</section>

{{-- ============ RATING WEBSITE ============ --}}
<section class="website-rating" id="website-rating">
    <div>
        <p class="website-rating__eyebrow">Bagikan pengalamanmu</p>
        <h2 class="display-title">Rating website</h2>
        @if ($websiteRating['count'] > 0)
            <div class="website-rating__score" aria-label="Rata-rata rating {{ $websiteRating['average'] }} dari 5">
                <span aria-hidden="true">★★★★★</span>
                <strong>{{ number_format($websiteRating['average'], 1, ',', '.') }}/5</strong>
                <small>{{ $websiteRating['count'] }} rating</small>
            </div>
        @else
            <p class="website-rating__empty">Belum ada rating. Jadilah yang pertama!</p>
        @endif
    </div>
    @auth
        <form class="website-rating__form" method="POST" action="{{ route('ratings.website') }}">
            @csrf
            <label>{{ $websiteRating['user_rating'] ? 'Ubah rating kamu' : 'Beri rating website' }}</label>
            <div class="website-rating__controls">
                <fieldset class="rating-icons">
                    <legend class="sr-only">Pilih rating website dari 1 sampai 5 bintang</legend>
                    @for ($score = 5; $score >= 1; $score--)
                        <input id="website-rating-{{ $score }}" type="radio" name="rating" value="{{ $score }}" required @checked((int) old('rating', $websiteRating['user_rating']) === $score)>
                        <label for="website-rating-{{ $score }}" title="{{ $score }} bintang" aria-label="{{ $score }} bintang">★</label>
                    @endfor
                </fieldset>
                <button class="btn btn--pink" type="submit">Kirim rating</button>
            </div>
        </form>
    @else
        <a class="btn btn--pink" href="{{ route('login') }}">Masuk untuk memberi rating</a>
    @endauth
</section>

{{-- ============ MISI ============ --}}
@include('partials.mission')

{{-- ============ FAQ ============ --}}
@include('partials.faq')
@endsection