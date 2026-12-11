<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Reads the organisation's confirmed facts. An unconfirmed fact is a marked placeholder or nothing. */
class Org
{
    public static function value(string $key): ?HtmlString
    {
        $v = config('organisation.'.$key);
        if (filled($v)) {
            return new HtmlString(e($v));
        }
        if (! config('organisation.show_placeholders')) {
            return null;
        }
        $label = config("organisation.labels.$key.1") ?? strtoupper(str_replace('_', ' ', $key));

        return new HtmlString('<span class="tbc">['.e($label).' TO BE CONFIRMED]</span>');
    }

    public static function person(array $p): ?HtmlString
    {
        if (filled($p['name'])) {
            return new HtmlString('<strong>'.e($p['name']).'</strong>');
        }

        return config('organisation.show_placeholders') ? new HtmlString('<span class="tbc">[NAME TO BE CONFIRMED]</span>') : null;
    }
}
