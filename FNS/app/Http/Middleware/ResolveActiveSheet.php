<?php

namespace App\Http\Middleware;

use App\Support\SheetContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveActiveSheet
{
    public function handle(Request $request, Closure $next): Response
    {
        SheetContext::reset();

        if ($request->user()) {
            SheetContext::active();
        }

        return $next($request);
    }
}
