<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Core\Auth;

class KontrakanAdmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        Auth::init();

        if (!Auth::check()) {
            return redirect('/login');
        }

        if (!Auth::isAdmin()) {
            flash('error', 'Akses ditolak: Hanya pengurus (admin) kontrakan yang dapat mengakses halaman ini.');
            return redirect('/');
        }

        return $next($request);
    }
}
