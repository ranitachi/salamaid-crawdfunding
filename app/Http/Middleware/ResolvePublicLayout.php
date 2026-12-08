<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menentukan layout yang dipakai halaman publik.
 *
 * Default memakai layout hasil redesign (public.layouts.app). Layout sebelum
 * redesign tetap dapat diakses dengan menambahkan ?ui=lama pada URL; pilihan
 * disimpan di session sampai pengunjung membuka ?ui=baru.
 */
class ResolvePublicLayout
{
    public const SESSION_KEY = 'public_ui';

    public const LAYOUT_CURRENT = 'public.layouts.app';

    public const LAYOUT_LEGACY = 'public.layouts.legacy';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession()) {
            $requested = $request->query('ui');

            if ($requested === 'lama') {
                $request->session()->put(self::SESSION_KEY, 'lama');
            } elseif ($requested === 'baru') {
                $request->session()->forget(self::SESSION_KEY);
            }

            $useLegacy = $request->session()->get(self::SESSION_KEY) === 'lama';
        } else {
            $useLegacy = $request->query('ui') === 'lama';
        }

        View::share('publicLayout', $useLegacy ? self::LAYOUT_LEGACY : self::LAYOUT_CURRENT);
        View::share('publicLayoutLegacy', $useLegacy);

        return $next($request);
    }
}
