<?php

namespace App\Support;

/**
 * Turns a plain <img src="/photos/name.jpg"> into a <picture> that offers AVIF, then WebP, then JPEG at three widths,
 * using the files and manifest written by tools/build-images.py. Names carry a content hash, so they can be cached for a year.
 */
class Photos
{
    private static ?array $manifest = null;

    public static function manifest(): array
    {
        if (self::$manifest === null) {
            $f = public_path('photos/manifest.json');
            self::$manifest = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }

        return self::$manifest;
    }

    public static function flush(): void
    {
        self::$manifest = null;
    }

    private static function set(string $name, array $m, string $ext): string
    {
        return implode(', ', array_map(fn ($w) => "/photos/{$name}.{$m['hash']}-{$w}.{$ext} {$w}w", $m['widths']));
    }

    /** @param  string  $img  one complete <img ...> tag whose src is /photos/<name>.jpg */
    public static function picture(string $img, string $sizes = '(min-width:900px) 50vw, 100vw'): string
    {
        if (! preg_match('~\bsrc="/photos/([a-z0-9-]+)\.jpg"~i', $img, $m) || ! ($e = self::manifest()[$m[1]] ?? null)) {
            return $img;
        }
        $name = $m[1];
        $mid = in_array(960, $e['widths'], true) ? 960 : max($e['widths']);
        $tag = preg_replace('~\bsrc="[^"]*"~', 'src="/photos/'.$name.'.'.$e['hash'].'-'.$mid.'.jpg" srcset="'.self::set($name, $e, 'jpg').'" sizes="'.$sizes.'" width="'.$e['w'].'" height="'.$e['h'].'"', $img, 1);

        return '<picture><source type="image/avif" srcset="'.self::set($name, $e, 'avif').'" sizes="'.$sizes.'"><source type="image/webp" srcset="'.self::set($name, $e, 'webp').'" sizes="'.$sizes.'">'.$tag.'</picture>';
    }
}
