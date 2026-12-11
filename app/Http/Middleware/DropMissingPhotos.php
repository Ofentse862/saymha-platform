<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Photograph slots are filled as images arrive. Until a file exists, its figure is left out of the page,
 * so visitors never see a broken image or alternative text where a photograph should be.
 */
class DropMissingPhotos
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $type = (string) $response->headers->get('Content-Type');
        if (! str_contains($type, 'text/html') || ! method_exists($response, 'getContent')) {
            return $response;
        }
        $html = $response->getContent();
        if ($html === false || ! str_contains($html, '<figure')) {
            return $response;
        }
        $html = preg_replace_callback('~<figure\b[^>]*>\s*<img\b[^>]*\bsrc="(/(?:photos|img)/[^"?#]+)"[^>]*>\s*(?:<figcaption\b.*?</figcaption>\s*)?</figure>~is', function ($m) {
            $path = public_path(ltrim($m[1], '/'));

            return is_file($path) ? $m[0] : '<i class="ph-gone" hidden></i>';
        }, $html);
        $response->setContent($html);

        return $response;
    }
}
