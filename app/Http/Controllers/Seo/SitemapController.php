<?php

namespace App\Http\Controllers\Seo;

use App\Application\Storefront\StorefrontCache;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Enums\VendorStatus;
use App\Domain\Sellers\Models\Vendor;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /**
     * XML sitemap of the public storefront: home, listing, active
     * categories, active stores and every publicly visible product.
     * Cached for an hour; catalog changes bust the cache through the
     * storefront cache version (see StorefrontCache).
     */
    public function __invoke(): Response
    {
        $xml = Cache::remember(
            'sitemap.xml.'.app(StorefrontCache::class)->version(),
            now()->addHour(),
            fn (): string => $this->build(),
        );

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function build(): string
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('products.index'), 'priority' => '0.9'],
        ];

        foreach (Category::query()->active()->orderBy('sort_order')->get() as $category) {
            $urls[] = [
                'loc' => route('products.index', ['category' => $category->slug]),
                'lastmod' => $category->updated_at?->toAtomString(),
                'priority' => '0.7',
            ];
        }

        foreach (Vendor::query()->where('status', VendorStatus::Active->value)->orderBy('name')->get() as $vendor) {
            $urls[] = [
                'loc' => route('store.show', ['slug' => $vendor->slug]),
                'lastmod' => $vendor->updated_at?->toAtomString(),
                'priority' => '0.7',
            ];
        }

        Product::query()
            ->publiclyVisible()
            ->with('vendor:id,slug')
            ->orderBy('id')
            ->chunk(500, function ($products) use (&$urls): void {
                foreach ($products as $product) {
                    $urls[] = [
                        'loc' => route('products.show', [
                            'vendorSlug' => $product->vendor->slug,
                            'productSlug' => $product->slug,
                        ]),
                        'lastmod' => $product->updated_at?->toAtomString(),
                        'priority' => '0.8',
                    ];
                }
            });

        $lines = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];

        foreach ($urls as $url) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e($url['loc']).'</loc>';

            if (! empty($url['lastmod'])) {
                $lines[] = '    <lastmod>'.$url['lastmod'].'</lastmod>';
            }

            $lines[] = '    <priority>'.$url['priority'].'</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines);
    }
}
