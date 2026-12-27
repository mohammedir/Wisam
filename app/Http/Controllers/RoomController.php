<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index()
    {
        $next = ClassSession::where('status', 'planned')->where('date', '>=', date('Y-m-d'))->selectRaw('room_id, COUNT(*) as total')->groupBy('room_id')->get()->pluck('total', 'room_id');

        return view('rooms', ['rooms' => Room::orderByDesc('active')->orderBy('name')->get(), 'next' => $next]);
    }

    public function store(Request $request)
    {
        Room::create($this->validated($request));

        return back()->with('ok', 'أُضيفت القاعة.');
    }

    public function update(Request $request, Room $room)
    {
        $room->update($this->validated($request) + ['active' => $request->boolean('active')]);

        return back()->with('ok', 'حُفظت القاعة.');
    }

    public function destroy(Room $room)
    {
        if ($room->sessions()->exists()) {
            return back()->withErrors(['name' => 'للقاعة «'.$room->name.'» حصص مسجلة. أوقفها بدلاً من حذفها.']);
        }
        $room->delete();

        return back()->with('ok', 'حُذفت القاعة.');
    }

    private function validated(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:80', 'capacity' => 'nullable|integer|min:1|max:1000']);
    }
}
