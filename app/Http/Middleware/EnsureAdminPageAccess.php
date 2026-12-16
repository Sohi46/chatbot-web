<?php

namespace App\Http\Middleware;

use App\Support\HakAksesAdmin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware: Proteksi Akses Halaman RBAC (`admin.page`)
 * Kegunaan: Mengecek hak akses baca/tulis per role admin (Superadmin, Admin, Operator, Pimpinan) sesuai rute yang diakses.
 */
class EnsureAdminPageAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = $request->route()?->getName();

        if (! HakAksesAdmin::bolehAksesRoute($routeName, $request->method())) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }

            return redirect()
                ->route('admin.dashboard')
                ->with('error', 'Anda tidak punya akses ke halaman tersebut.');
        }

        $page = HakAksesAdmin::pageFromRoute($routeName);
        View::share('canWrite', $page ? HakAksesAdmin::bolehTulis($page) : ! HakAksesAdmin::isPimpinan());

        return $next($request);
    }
}
