<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** يخرج المستخدم فوراً إذا أوقف المدير حسابه، ويمنع حفظ صفحات النظام في المتصفح. */
class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['email' => 'هذا الحساب موقوف. راجع مدير النظام.']);
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        return $response;
    }
}
