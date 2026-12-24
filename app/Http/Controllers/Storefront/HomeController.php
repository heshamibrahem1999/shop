<?php

namespace App\Http\Controllers\Storefront;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $homepage = config('shop-homepage');

        $homepage['heroSlides'] = array_map(
            static fn (array $slide): array => [
                ...$slide,
                'image' => asset($slide['image']),
            ],
            $homepage['heroSlides'],
        );

        return view('storefront.home', [
            'homepage' => $homepage,
        ]);
    }
}
