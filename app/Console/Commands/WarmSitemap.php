<?php

namespace App\Console\Commands;

use App\Application\Storefront\StorefrontCache;
use App\Http\Controllers\Seo\SitemapController;
use Illuminate\Console\Command;

class WarmSitemap extends Command
{
    protected $signature = 'shop:warm-sitemap';

    protected $description = 'Rebuild and cache the XML sitemap';

    public function handle(StorefrontCache $cache, SitemapController $sitemap): int
    {
        // Bump the version so stale entries are dropped, then build
        // the fresh sitemap into the cache for the next visitor.
        $cache->flush();
        $sitemap();

        $this->info('Sitemap cache warmed.');

        return self::SUCCESS;
    }
}
