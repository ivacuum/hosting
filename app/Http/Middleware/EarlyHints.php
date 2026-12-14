<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Vite;
use Illuminate\Foundation\ViteException;
use Illuminate\Http\Request;

class EarlyHints
{
    public function __construct(private Vite $vite) {}

    public function handle(Request $request, \Closure $next)
    {
        if (!$request->isMethodCacheable()) {
            return $next($request);
        }

        $response = $next($request);

        if (!str_starts_with($response->headers->get('Content-Type', ''), 'text/html')) {
            return $response;
        }

        // Еще middleware AddLinkHeadersForPreloadedAssets полезен,
        // но он не сделает preconnect к доменам
        $links = [
            '<https://life.ivacuum.org>; rel=preconnect',
            '<https://ivacuum.org>; rel=preconnect',
        ];

        if (!$this->vite->isRunningHot()) {
            $assets = [
                'resources/css/app.css' => 'rel=preload; as=style',
                'resources/js/app.js' => 'rel=modulepreload; as=script; crossorigin',
                'resources/css/InterVariable.woff2' => 'rel=preload; as=font; crossorigin',
            ];

            try {
                foreach ($assets as $asset => $attributes) {
                    $url = $this->vite->asset($asset);

                    if ($url !== '') {
                        $links[] = "<{$url}>; {$attributes}";
                    }
                }
            } catch (ViteException) {
            }
        }

        $response->headers->set('Link', implode(', ', $links));

        return $response;
    }
}
