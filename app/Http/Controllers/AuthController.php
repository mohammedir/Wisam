<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt([...$data, 'active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'البريد أو كلمة المرور غير صحيحة.'])->onlyInput('email', 'remember');
        }
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        // خروج من هذا الجهاز فقط، وتبقى بقية الأجهزة مفتوحة
        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function password()
    {
        return view('password');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:8|confirmed']);
        $keep = $request->cookies->has(Auth::getRecallerName());
        $request->user()->changePassword($data['password']);
        Auth::login($request->user(), $keep);
        $request->session()->put('device', $request->user()->deviceKey());

        return redirect('/')->with('ok', 'تغيّرت كلمة المرور، وخرجت بقية الأجهزة من هذا الحساب.');
    }
}
