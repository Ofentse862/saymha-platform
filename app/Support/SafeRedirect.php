<?php

namespace App\Support;

/**
 * Accepts only same-site relative paths into known areas of the site (an allowlist of first path segments). Anything else falls back.
 * Blocks absolute URLs, protocol-relative URLs, backslash tricks and control characters.
 */
class SafeRedirect
{
    /** First path segments that a ?next= value or stored intent may point to. */
    public const ALLOWED_SEGMENTS = [
        'my-saymha', 'apply', 'enrol', 'membership', 'volunteer', 'volunteering', 'courses', 'course', 'learning', 'research',
        'research-library', 'sponsor', 'events', 'programmes', 'chapters', 'contact', 'partnerships', 'opportunities',
        'participation', 'about', 'oli', 'two-factor', 'admin', 'thank-you',
    ];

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

        // Allowlist: only the first path segment of known internal areas is accepted.
        $segment = strtolower(explode('/', ltrim($parts['path'] ?? '/', '/'))[0]);
        if (! in_array($segment, self::ALLOWED_SEGMENTS, true) && ! preg_match('/^enrol-\d+$/', $segment)) {
            return $fallback;
        }

        return $target;
    }
}
