<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Base;

/**
 * Same CSRF verification as the framework. The readable XSRF-TOKEN cookie is switched off: this site
 * sends the token in a hidden field of each form and has no script that needs to read it, so there is
 * no reason to hand a script-readable copy to the browser (and it cannot carry the __Host- prefix).
 */
class PreventRequestForgery extends Base
{
    protected $addHttpCookie = false;
}
