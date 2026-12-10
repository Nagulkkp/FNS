<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PjaxHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET')) {
            $vary = $response->headers->get('Vary');
            $parts = $vary ? array_map('trim', explode(',', $vary)) : [];
            if (! in_array('X-PJAX', $parts, true)) {
                $parts[] = 'X-PJAX';
                $response->headers->set('Vary', implode(', ', $parts));
            }
        }

        return $response;
    }
}
