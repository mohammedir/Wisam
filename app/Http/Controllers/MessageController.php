<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Setting;
use App\Services\Messaging;
use App\Services\StudentFilter;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request, StudentFilter $filter, Messaging $messaging)
    {
        $user = $request->user();
        $f = $filter->read($request, $user);
        unset($f['sort']);
        $dial = Messaging::dial();
        $only = (int) $request->input('student') ?: null;
        $data = $dial ? [
            'user' => $user->id, 'money' => $user->can('payments.view'), 'owing' => isset($f['owing']), 'filtered' => $f !== [] || $only,
            'picked' => $request->boolean('picked'), 'promo' => (int) $request->input('promo') ?: null, 'center' => Setting::get('center_name', config('app.name')),
            'people' => $messaging->people($f, $user, $dial, $only), 'offers' => $user->can('courses.view') ? $messaging->offers() : [], 'edit' => $user->can('students.manage') ? route('students') : null,
        ] : null;

        return view('messages.index', [
            'f' => $f, 'tags' => $only || $request->boolean('picked') ? [] : $filter->describe($f), 'dial' => $dial, 'data' => $data, 'only' => $only, 'picked' => $request->boolean('picked'),
            'courses' => Course::where('active', true)->orderBy('name')->get(), 'guess' => config('center.currency_dials')[Setting::get('currency', 'SAR')] ?? '',
        ]);
    }

    public function dial(Request $request)
    {
        Setting::put($request->validate(['dial' => 'required|in:'.implode(',', array_keys(config('center.dials')))]));

        return back()->with('ok', 'حُفظ مفتاح الدولة.');
    }
}
