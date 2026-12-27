<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Teacher;
use App\Services\Scheduler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    public function __construct(private Scheduler $scheduler) {}

    public function index(Request $request)
    {
        $date = $this->day('date', date('Y-m-d'));
        $view = $request->input('view') === 'week' ? 'week' : 'day';
        $start = $date;
        while ($view === 'week' && (int) date('w', strtotime($start)) !== 6) {
            $start = shift_date($start, '-1 day');
        }
        $days = $view === 'week' ? array_map(fn ($i) => shift_date($start, "+$i day"), range(0, 6)) : [$date];
        $sessions = ClassSession::with(['course', 'room', 'teacher'])->visibleTo($request->user())->whereIn('date', $days)
            ->when($request->input('room'), fn ($q, $room) => $q->where('room_id', $room))->orderBy('starts_at')->get();
        $used = $sessions->pluck('room_id')->all();
        $rooms = Room::orderBy('name')->get()->filter(fn ($r) => $r->active || in_array($r->id, $used))->values();
        $open = intdiv(min([to_minutes(Setting::get('opens_at', '08:00')), ...$sessions->map(fn ($s) => to_minutes($s->starts_at))->all()]), 60);
        $close = (int) ceil(max([to_minutes(Setting::get('closes_at', '22:00')), ...$sessions->map(fn ($s) => to_minutes($s->ends_at))->all()]) / 60);

        return view('schedule.index', compact('date', 'view', 'days', 'sessions', 'rooms', 'open', 'close'));
    }

    public function create(Request $request)
    {
        return view('schedule.form', $this->options() + ['session' => null]);
    }

    public function edit(ClassSession $session)
    {
        return view('schedule.form', $this->options() + ['session' => $session]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request) + $request->validate([
            'repeat' => 'nullable|boolean', 'until' => 'nullable|required_if:repeat,1|date_format:Y-m-d|after_or_equal:date',
            'days' => 'nullable|required_if:repeat,1|array', 'days.*' => 'integer|between:0,6',
        ]);
        $dates = $this->scheduler->dates($data['date'], $request->boolean('repeat') ? $data['until'] : null, $data['days'] ?? []);
        if (! $dates) {
            return back()->withInput()->withErrors(['days' => 'لا يوجد أي يوم مطابق في هذه الفترة.']);
        }

        return $this->reserve($request, $data, $dates, null);
    }

    public function update(Request $request, ClassSession $session)
    {
        return $this->reserve($request, $this->validated($request), [$request->input('date')], $session);
    }

    /** الفحص والحفظ داخل معاملة واحدة مع قفل القاعة، حتى لا يحجز موظفان الوقت نفسه معاً. */
    private function reserve(Request $request, array $data, array $dates, ?ClassSession $session)
    {
        $teacher = (int) ($data['teacher_id'] ?? 0) ?: (int) Course::findOrFail($data['course_id'])->teacher_id;
        $row = ['teacher_id' => $teacher] + array_intersect_key($data, array_flip(['course_id', 'room_id', 'type', 'starts_at', 'ends_at', 'note']));

        [$saved, $conflicts] = DB::transaction(function () use ($request, $data, $dates, $session, $teacher, $row) {
            Room::where('id', $data['room_id'])->lockForUpdate()->first();
            Teacher::where('id', $teacher)->lockForUpdate()->first();
            $conflicts = $session && $session->status === 'cancelled' ? collect()
                : $this->scheduler->conflicts($dates, $data['starts_at'], $data['ends_at'], (int) $data['room_id'], $teacher, $session?->id);
            $free = array_values(array_diff($dates, $conflicts->pluck('date')->all()));
            if ($conflicts->isNotEmpty() && ! ($request->boolean('skip') && $free && ! $session)) {
                return [0, $conflicts];
            }
            if ($session) {
                $session->update($row + ['date' => $dates[0]]);

                return [1, $conflicts];
            }
            foreach ($free as $date) {
                ClassSession::create($row + ['date' => $date, 'status' => 'planned']);
            }

            return [count($free), $conflicts];
        });

        if (! $saved) {
            return back()->withInput()->with('conflicts', $conflicts->take(6)->map(fn ($s) => [
                'text' => $s->course->name.' – '.$s->room->name.'، '.ar_date($s->date, true).' من '.time12($s->starts_at).' إلى '.time12($s->ends_at),
                'why' => $s->room_id == $data['room_id'] ? 'القاعة محجوزة' : 'المدرس '.$s->teacher->name.' لديه حصة',
            ])->all())->with('conflict_count', $conflicts->pluck('date')->unique()->count())->with('date_count', count($dates))
                ->with('suggest', $this->scheduler->suggest($dates, $data['starts_at'], $data['ends_at'], (int) $data['room_id'], $teacher, (int) $data['course_id'], $session?->id));
        }
        $skipped = count($dates) - $saved;

        return redirect()->route('schedule', ['date' => $dates[0]])->with('ok', $session ? 'حُفظ التعديل.' : "حُجزت $saved حصة.".($skipped ? " وتُخطي $skipped موعد متعارض." : ''));
    }

    public function show(Request $request, ClassSession $session)
    {
        $this->own($request, $session);
        $present = $session->attendances()->get()->mapWithKeys(fn ($a) => [$a->student_id => $a->present])->all();
        $students = $session->roster();

        return view('schedule.show', compact('session', 'students', 'present'));
    }

    public function attendance(Request $request, ClassSession $session)
    {
        $this->own($request, $session);
        $request->validate(['present' => 'nullable|array', 'present.*' => 'integer']);
        abort_if($session->status === 'cancelled', 422, 'هذه الحصة ملغاة.');
        if ($session->date > date('Y-m-d')) {
            return back()->withErrors(['present' => 'لا يمكن تسجيل حضور حصة لم يحن يومها.']);
        }
        $here = array_map('intval', $request->input('present', []));
        DB::transaction(function () use ($session, $here) {
            foreach ($session->roster() as $student) {
                Attendance::updateOrCreate(
                    ['class_session_id' => $session->id, 'student_id' => $student->id],
                    ['course_id' => $session->course_id, 'present' => in_array($student->id, $here, true)]
                );
            }
            if ($session->status !== 'done') {
                // يُثبَّت أجر الحصة وقت إقامتها
                $course = $session->course;
                $session->update(['status' => 'done', 'teacher_fee' => $course->teacher_pay === 'session' ? $course->teacher_pay_value : 0]);
            }
        });

        return redirect()->route('schedule', ['date' => $session->date])->with('ok', 'تم حفظ الحضور.');
    }

    public function status(Request $request, ClassSession $session)
    {
        $data = $request->validate(['status' => 'required|in:planned,cancelled']);
        $clash = $data['status'] === 'planned' && $session->status === 'cancelled'
            && $this->scheduler->conflicts([$session->date], $session->starts_at, $session->ends_at, $session->room_id, $session->teacher_id, $session->id)->isNotEmpty();
        if ($clash) {
            return back()->withErrors(['status' => 'حُجز هذا الوقت لحصة أخرى. عدّل موعد الحصة أولاً ثم استعدها.']);
        }
        DB::transaction(function () use ($session, $data) {
            $session->attendances()->delete();
            $session->update(['status' => $data['status'], 'teacher_fee' => 0]);
        });

        return back()->with('ok', $data['status'] === 'cancelled' ? 'أُلغيت الحصة وأصبح وقت القاعة متاحاً.' : 'عادت الحصة إلى الجدول.');
    }

    public function destroy(ClassSession $session)
    {
        if ($session->status === 'done') {
            return back()->withErrors(['status' => 'سُجّل حضور هذه الحصة. ألغِ الحصة أولاً إن أردت حذفها.']);
        }
        $date = $session->date;
        $session->delete();

        return redirect()->route('schedule', ['date' => $date])->with('ok', 'حُذفت الحصة.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'course_id' => 'required|exists:courses,id', 'room_id' => 'required|exists:rooms,id', 'teacher_id' => 'nullable|exists:teachers,id',
            'type' => 'required|in:'.implode(',', array_keys(config('center.types'))), 'date' => 'required|date_format:Y-m-d',
            'starts_at' => 'required|date_format:H:i', 'ends_at' => 'required|date_format:H:i|after:starts_at', 'note' => 'nullable|string|max:200',
        ]);
    }

    private function options(): array
    {
        return [
            'courses' => Course::where('active', true)->orderBy('name')->get(), 'rooms' => Room::where('active', true)->orderBy('name')->get(),
            'teachers' => Teacher::where('active', true)->orderBy('name')->get(),
        ];
    }

    private function own(Request $request, ClassSession $session): void
    {
        $user = $request->user();
        abort_if($user->teacher_id && ! $user->is_admin && $user->teacher_id != $session->teacher_id, 403);
    }
}
