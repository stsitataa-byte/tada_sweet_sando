<?php

namespace App\Http\Controllers;

use App\Models\CustomerRating;
use App\Models\Product;
use App\Support\Cart;

class PageController extends Controller
{
    public function home()
    {
        [$catalog, $websiteRating] = $this->catalogWithRatings();

        return view('home', [
            'catalog' => $catalog,
            'websiteRating' => $websiteRating,
            'storeProducts' => Product::query()->where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function shop()
    {
        [$catalog] = $this->catalogWithRatings();

        return view('shop', [
            'catalog' => $catalog,
            'storeProducts' => Product::query()->where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function about()
    {
        [$catalog] = $this->catalogWithRatings();

        return view('about', ['catalog' => $catalog]);
    }

    /** Halaman menu tiga kolom. /menu = varian pertama, /menu/{slug} = varian tertentu. */
    public function product(?string $slug = null)
    {
        [$catalog] = $this->catalogWithRatings();

        if (empty($catalog)) {
            abort(404);
        }

        $slug = $slug ?? array_key_first($catalog);

        if (! isset($catalog[$slug])) {
            abort(404);
        }

        return view('product', [
            'catalog' => $catalog,
            'current' => $catalog[$slug],
        ]);
    }

    private function catalogWithRatings(): array
    {
        $catalog = Cart::catalog();
        $subjects = ['website'];
        foreach (array_keys($catalog) as $slug) {
            $subjects[] = 'menu:'.$slug;
        }

        $summaries = CustomerRating::query()
            ->selectRaw('subject, AVG(rating) AS average_rating, COUNT(*) AS rating_count')
            ->whereIn('subject', $subjects)
            ->groupBy('subject')
            ->get()
            ->keyBy('subject');

        $userRatings = auth()->check()
            ? CustomerRating::query()
                ->where('user_id', auth()->id())
                ->whereIn('subject', $subjects)
                ->pluck('rating', 'subject')
                ->map(fn ($rating) => (int) $rating)
            : collect();

        foreach ($catalog as $slug => &$product) {
            $summary = $summaries->get('menu:'.$slug);
            $product['rating'] = $summary ? round((float) $summary->average_rating, 1) : null;
            $product['rating_count'] = $summary ? (int) $summary->rating_count : 0;
            $product['user_rating'] = $userRatings->get('menu:'.$slug);
        }
        unset($product);

        $websiteSummary = $summaries->get('website');

        return [
            $catalog,
            [
                'average' => $websiteSummary ? round((float) $websiteSummary->average_rating, 1) : null,
                'count' => $websiteSummary ? (int) $websiteSummary->rating_count : 0,
                'user_rating' => $userRatings->get('website'),
            ],
        ];
    }
}
