<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings');
    }

    public function update(Request $request)
    {
        Setting::put($request->validate([
            'center_name' => 'required|string|max:120', 'phone' => 'nullable|string|max:60', 'currency' => 'required|in:'.implode(',', array_keys(config('center.currencies'))),
            'dial' => 'nullable|in:'.implode(',', array_keys(config('center.dials'))),
            'opens_at' => 'required|date_format:H:i', 'closes_at' => 'required|date_format:H:i|after:opens_at',
        ]));

        return back()->with('ok', 'حُفظت الإعدادات.');
    }
}
