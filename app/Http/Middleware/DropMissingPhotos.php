<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Photograph slots are filled as images arrive. Until a file exists,
 * the figure keeps its box (a plain forest tone) and the missing image is left out, so visitors never see a broken image
 * or alternative text and cards never collapse.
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

            if (is_file($path)) {
                return $m[0];
            }
            // Keep the figure and its aspect-ratio box; only the missing image and its caption are left out.
            $box = preg_replace('~<img\b[^>]*>|<figcaption\b.*?</figcaption>~is', '', $m[0]);

            return preg_replace('~<figure\b([^>]*?)(?:\sclass="([^"]*)")?([^>]*)>~i', '<figure$1 class="$2 ph-empty"$3>', $box, 1);
        }, $html);
        $response->setContent($html);

        return $response;
    }
}
