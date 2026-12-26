<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthAdmin
{
    /** Halaman yang boleh dibuka staff. Selain ini khusus admin. */
    private const STAFF_PATHS = [
        'admin/search',
        'admin/brand*',
        'admin/categories',
        'admin/category-*',
        'admin/product*',
        'admin/orders*',
        'admin/stock-movements',
        'admin/reviews*',
        'admin/contact-messages*',
        'admin/setting',
        'admin/setting/profile',
        'admin/setting/avatar',
    ];
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $role = $request->user()?->utype;

        if ($role === 'ADM') {
            return $next($request);
        }

        if ($role === 'STF') {
            // Dashboard berisi angka penjualan, staff diarahkan ke pesanan
            if ($request->is('admin')) {
                return redirect()->route('admin.orders');
            }

            abort_unless($request->is(...self::STAFF_PATHS), 403);

            return $next($request);
        }

        return redirect()->route('login')->with('error', 'You must be an administrator to access this page.');
    }
}
