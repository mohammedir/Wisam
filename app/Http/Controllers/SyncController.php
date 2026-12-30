<?php

namespace App\Http\Controllers;

use App\Services\OfflineData;
use App\Services\OfflineSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SyncController extends Controller
{
    /** من المستخدم الحالي؟ وهل سمح بحفظ البيانات على هذا الجهاز؟ */
    public function hello(Request $request)
    {
        return response()->json(['user' => $request->user()->id, 'name' => $request->user()->name, 'token' => csrf_token(), 'keep' => $this->trusted($request)]);
    }

    public function data(Request $request, OfflineData $data)
    {
        abort_if(! $this->trusted($request), 403, 'هذا الجهاز غير مسموح له بحفظ البيانات.');

        return response()->json($data->build($request->user()));
    }

    public function push(Request $request, OfflineSync $sync)
    {
        $ops = $request->input('ops', []);
        abort_if(! is_array($ops) || count($ops) > 50, 422);

        return response()->json(['results' => array_map(fn ($op) => $sync->apply(is_array($op) ? $op : [], $request->user()), array_values($ops))]);
    }

    private function trusted(Request $request): bool
    {
        return $request->cookies->has(Auth::getRecallerName());
    }
}
