<?php

namespace App\Support\Seo;

/**
 * Builds the meta/structured-data payload a page hands to the layout:
 * title, description, canonical URL, social image and JSON-LD blocks.
 */
final class SeoData
{
    /**
     * @param  array<int, array<string, mixed>>  $jsonLd
     * @return array<string, mixed>
     */
    public static function make(
        ?string $title = null,
        ?string $description = null,
        ?string $canonical = null,
        ?string $image = null,
        string $type = 'website',
        array $jsonLd = [],
    ): array {
        return [
            'title' => $title ?: __('Shop — Everything you love, all in one place'),
            'description' => $description ?: __('Browse products, flash deals and local stores. Pay cash on delivery.'),
            'canonical' => $canonical ?: url()->current(),
            'image' => $image,
            'type' => $type,
            'jsonLd' => $jsonLd,
        ];
    }

    /** @return array<string, mixed> */
    public static function organization(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => config('app.name', 'Shop'),
            'url' => url('/'),
        ];
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $crumbs
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                fn (array $crumb, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ],
                $crumbs,
                array_keys($crumbs),
            ),
        ];
    }
}
