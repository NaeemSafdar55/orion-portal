<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops a logged out session's pages being read from the browser's back
 * and forward cache. Checklist item 5.
 *
 * Headers are set through $response->headers, which every response type
 * carries. The earlier version used withHeaders(), which only exists on
 * Illuminate responses, so it threw on a file download, where Laravel
 * hands back a plain Symfony StreamedResponse.
 */
class PreventBackHistory
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');

        return $response;
    }
}
