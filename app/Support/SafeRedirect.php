<?php

namespace App\Support;

/**
 * Accepts only same-site relative paths. Anything else falls back.
 * Blocks absolute URLs, protocol-relative URLs, backslash tricks and control characters.
 */
class SafeRedirect
{
    public static function path(?string $target, string $fallback = '/my-saymha'): string
    {
        if ($target === null || $target === '') {
            return $fallback;
        }
        if (! str_starts_with($target, '/') || str_starts_with($target, '//') || str_contains($target, '\\')) {
            return $fallback;
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $target) || preg_match('#^/[a-z][a-z0-9+.-]*:#i', $target)) {
            return $fallback;
        }
        $parts = parse_url($target);
        if ($parts === false || isset($parts['host']) || isset($parts['scheme'])) {
            return $fallback;
        }

        return $target;
    }
}
