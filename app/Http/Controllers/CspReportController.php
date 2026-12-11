<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Collects Content-Security-Policy violation reports into the application log. Stores no address and no cookies. */
class CspReportController extends Controller
{
    public function __invoke(Request $r)
    {
        $raw = substr((string) $r->getContent(), 0, 8192);
        $data = json_decode($raw, true);
        $rep = is_array($data) ? ($data['csp-report'] ?? ($data[0]['body'] ?? $data)) : null;
        if (is_array($rep)) {
            $keep = ['document-uri', 'documentURL', 'violated-directive', 'effective-directive', 'effectiveDirective', 'blocked-uri', 'blockedURL', 'source-file', 'sourceFile', 'line-number', 'lineNumber', 'disposition'];
            Log::warning('csp.violation', array_map(fn ($v) => is_scalar($v) ? mb_substr((string) $v, 0, 300) : null, array_intersect_key($rep, array_flip($keep))));
        }

        return response('', 204);
    }
}
