<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Installable-app pieces: the web app manifest, the service
 * worker (offline fallback plus static-asset caching), and the
 * offline page the worker falls back to.
 */
class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => config('app.name', 'Shop'),
            'short_name' => config('app.name', 'Shop'),
            'description' => __('Products from local stores, with cash on delivery.'),
            'lang' => app()->getLocale(),
            'dir' => app()->getLocale() === 'ar' ? 'rtl' : 'ltr',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#047857',
            'icons' => [
                [
                    'src' => '/icons/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/icons/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/icons/icon-maskable-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }

    public function serviceWorker(): Response
    {
        $script = <<<'JS'
        const CACHE = 'shop-static-v1';
        const PRECACHE = ['/offline', '/manifest.webmanifest', '/icons/icon-192.png', '/icons/icon-512.png'];

        self.addEventListener('install', (event) => {
            event.waitUntil(
                caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
            );
        });

        self.addEventListener('activate', (event) => {
            event.waitUntil(
                caches.keys()
                    .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
                    .then(() => self.clients.claim())
            );
        });

        self.addEventListener('fetch', (event) => {
            const { request } = event;

            if (request.method !== 'GET') {
                return;
            }

            const url = new URL(request.url);

            if (url.origin !== self.location.origin) {
                return;
            }

            // Page navigations: network first so shoppers always see
            // fresh prices, with the offline page as fallback.
            if (request.mode === 'navigate') {
                event.respondWith(
                    fetch(request).catch(() => caches.match('/offline'))
                );
                return;
            }

            // Static assets (built CSS/JS, fonts, images): cache
            // first, refreshed in the background.
            if (/\.(?:css|js|woff2?|png|jpe?g|webp|gif|svg|ico)$/.test(url.pathname)) {
                event.respondWith(
                    caches.match(request).then((cached) => {
                        const network = fetch(request).then((response) => {
                            if (response.ok) {
                                const copy = response.clone();
                                caches.open(CACHE).then((cache) => cache.put(request, copy));
                            }
                            return response;
                        }).catch(() => cached);

                        return cached || network;
                    })
                );
            }
        });
        JS;

        return response($script)
            ->header('Content-Type', 'application/javascript')
            ->header('Cache-Control', 'no-cache');
    }

    public function offline(): View
    {
        return view('pwa.offline');
    }
}
