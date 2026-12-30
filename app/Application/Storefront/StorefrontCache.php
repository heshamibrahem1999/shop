<?php

namespace App\Application\Storefront;

use Illuminate\Support\Facades\Cache;

/**
 * Versioned cache keys for public storefront data (homepage sections,
 * category navigation, sitemap). Bumping the version invalidates every
 * entry at once, which works on cache stores without tag support
 * (file, database) as well as Redis.
 */
final class StorefrontCache
{
    private const VERSION_KEY = 'storefront.cache.version';

    public function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn (): int => 1);
    }

    public function key(string $name): string
    {
        return 'storefront.'.$name.'.v'.$this->version();
    }

    public function flush(): void
    {
        Cache::forever(self::VERSION_KEY, $this->version() + 1);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function remember(string $name, int $seconds, callable $callback): mixed
    {
        return Cache::remember($this->key($name), $seconds, $callback);
    }
}
