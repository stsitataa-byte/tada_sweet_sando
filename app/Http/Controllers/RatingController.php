<?php

namespace App\Http\Controllers;

use App\Models\CustomerRating;
use App\Support\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function website(Request $request): RedirectResponse
    {
        return $this->save($request, 'website', 'Terima kasih atas rating website TADA.');
    }

    public function menu(Request $request, string $slug): RedirectResponse
    {
        abort_unless(array_key_exists($slug, Cart::products()), 404);

        return $this->save($request, 'menu:'.$slug, 'Terima kasih atas rating menu.');
    }

    private function save(Request $request, string $subject, string $message): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
        ], [
            'rating.required' => 'Pilih rating dari 1 sampai 5.',
            'rating.between' => 'Rating harus antara 1 sampai 5.',
        ]);

        CustomerRating::updateOrCreate(
            ['user_id' => $request->user()->id, 'subject' => $subject],
            ['rating' => $data['rating']],
        );

        return back()->with('success', $message);
    }
}
