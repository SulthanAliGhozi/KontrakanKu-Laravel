<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class NormalizeCsrfToken
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->has('csrf_token') && !$request->has('_token')) {
            $request->merge(['_token' => $request->input('csrf_token')]);
        }
        return $next($request);
    }
}
