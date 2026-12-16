<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware: Proteksi Autentikasi Admin (`admin.auth`)
 * Kegunaan: Memastikan pengakses halaman admin sudah terautentikasi dan memiliki peran (role) panel admin yang sah.
 */
class EnsureAdminAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin || ! $admin->isPanelAdmin()) {
            Auth::guard('admin')->logout();

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
