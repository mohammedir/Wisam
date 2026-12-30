<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** يخرج المستخدم إذا أوقف المدير حسابه أو تغيّرت كلمة المرور، ويمنع حفظ صفحات النظام في المتصفح. */
class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = $request->user()) {
            $session = $request->session();
            $session->has('device') || $session->put('device', $user->deviceKey());
            $message = ! $user->active ? 'هذا الحساب موقوف. راجع مدير النظام.'
                : ($session->get('device') !== $user->deviceKey() ? 'تغيّرت كلمة المرور. سجّل الدخول من جديد.' : null);
            if ($message) {
                Auth::logoutCurrentDevice();
                $session->invalidate();
                $session->regenerateToken();

                return $request->expectsJson() ? response()->json(['message' => $message], 401) : redirect('/login')->withErrors(['email' => $message]);
            }
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        return $response;
    }
}
