<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Room;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\Finance;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Finance $finance)
    {
        $user = $request->user();
        $today = date('Y-m-d');
        $sees = $user->can('schedule.view') || $user->can('attendance.manage');
        $sessions = fn () => ClassSession::with(['course', 'room', 'teacher'])->visibleTo($user);

        // خطوات تجهيز المركز، تظهر للمدير حتى تكتمل
        $setup = $user->is_admin ? [
            ['أضف القاعات', 'اكتب اسم كل قاعة في المركز', 'rooms', Room::query()->exists()],
            ['أضف المدرسين', 'الاسم ورقم الهاتف', 'teachers', Teacher::query()->exists()],
            ['أنشئ الدورات', 'سعر الدورة وأجر مدرسها', 'courses.create', Course::query()->exists()],
            ['سجّل الطلاب', 'الاسم ورقم التواصل يكفيان', 'students.create', Student::query()->exists()],
            ['احجز أول حصة', 'اختر الدورة والقاعة والوقت', 'schedule.create', ClassSession::query()->exists()],
        ] : [];

        return view('dashboard', [
            'setup' => array_filter($setup, fn ($s) => ! $s[3]) ? $setup : [],
            'today' => $sees ? $sessions()->where('date', $today)->orderBy('starts_at')->get() : null,
            'late' => $user->can('attendance.manage')
                ? $sessions()->where('status', 'planned')->where('date', '<', $today)->orderByDesc('date')->limit(8)->get() : null,
            'debts' => $user->can('payments.view') ? $finance->balances()->filter(fn ($e) => $e->balance > 0)->sortByDesc('balance')->values() : null,
            'owed' => $user->can('payouts.view') ? $finance->teacherBalances()->sum(fn ($r) => max(0, $r->balance)) : null,
            'report' => $user->can('reports.view') ? $finance->report(date('Y-m-01'), $today) : null,
        ]);
    }
}
