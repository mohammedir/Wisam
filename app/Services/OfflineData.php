<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;

/** نسخة البيانات التي تُحفظ على الجهاز. لا يخرج منها إلا ما تسمح به صلاحيات المستخدم. */
class OfflineData
{
    public function __construct(private Finance $finance) {}

    public function build(User $user): array
    {
        $abilities = array_merge(...array_map('array_keys', array_values(config('center.permissions'))));
        $can = [];
        foreach ($abilities as $ability) {
            $can[$ability] = $user->can($ability);
        }
        $schedule = $can['schedule.view'] || $can['schedule.manage'] || $can['attendance.manage'];
        $money = $can['payments.view'];
        $year = shift_date(date('Y-m-d'), '-12 month');
        $code = Setting::get('currency', 'SAR');

        $sessions = $schedule ? ClassSession::query()->visibleTo($user)->where('date', '>=', shift_date(date('Y-m-d'), '-6 month'))->orderBy('date')->orderBy('starts_at')->get() : collect();
        // المدرس يحتاج أسماء طلاب دوراته فقط لتسجيل الحضور
        $scoped = ! $can['students.view'] && ! $money && ! $can['students.manage'];
        $mine = $sessions->pluck('course_id')->unique()->all();
        $enrollments = $can['students.view'] || $can['courses.view'] || $money || $can['students.manage'] || $can['attendance.manage']
            ? $this->finance->balances()->filter(fn ($e) => ! $scoped || $can['courses.view'] || in_array($e->course_id, $mine))->values() : collect();
        $dates = $money ? $enrollments->reduce(fn ($all, $e) => $all + $e->payment_dates, []) : [];
        $seen = [];
        if ($can['attendance.manage']) {
            foreach ($sessions->pluck('id')->all() ? array_chunk($sessions->pluck('id')->all(), 500) : [] as $ids) {
                foreach (Attendance::whereIn('class_session_id', $ids)->get() as $a) {
                    $seen[$a->class_session_id][$a->student_id] = $a->present ? 1 : 0;
                }
            }
        }
        $names = $enrollments->pluck('student_id')->unique()->all();
        $prices = $can['courses.view'] || $can['students.manage'] || $money;
        $reports = null;
        if ($can['reports.view']) {
            $last = shift_date(date('Y-m-01'), '-1 day');
            foreach (['هذا الشهر' => [date('Y-m-01'), date('Y-m-t')], 'الشهر الماضي' => [substr($last, 0, 8).'01', $last], 'هذه السنة' => [date('Y-01-01'), date('Y-12-31')]] as $name => [$from, $to]) {
                $r = $this->finance->report($from, $to);
                $reports[] = ['name' => $name] + array_intersect_key($r, array_flip(['revenue', 'payouts', 'expenses', 'net', 'sessions', 'hours']))
                    + ['courses' => $r['courses']->map(fn ($c) => ['name' => $c->name, 'revenue' => $c->revenue, 'cost' => $c->cost, 'profit' => $c->profit])->values()->all()];
            }
        }

        return [
            'user' => ['id' => $user->id, 'name' => $user->name, 'teacher_id' => $user->is_admin ? null : $user->teacher_id],
            'can' => $can,
            'at' => date('c'),
            'center' => [
                'name' => Setting::get('center_name', config('app.name')), 'phone' => Setting::get('phone'), 'sign' => config('center.currencies')[$code][1], 'decimals' => config('center.currencies')[$code][2],
                'opens' => Setting::get('opens_at', '08:00'), 'closes' => Setting::get('closes_at', '22:00'),
                'types' => (object) Lists::options('types'), 'methods' => (object) Lists::options('methods'), 'billing' => config('center.billing'), 'expenses' => Lists::keys('expenses'),
                'accounts' => Lists::accounts(), 'grades' => Lists::keys('grades'), 'areas' => Lists::keys('areas'), 'genders' => config('center.genders'),
                'names' => array_map(fn ($i) => $i->name, Lists::items('methods')),
            ],
            'rooms' => $schedule ? Room::orderBy('name')->get()->map(fn ($r) => $r->only(['id', 'name', 'capacity', 'active']))->all() : [],
            'teachers' => Teacher::orderBy('name')->get()->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'active' => $t->active] + ($can['teachers.manage'] ? ['phone' => $t->phone] : []) + ($can['payouts.view'] ? ['salary' => $t->monthly_salary] : []))->all(),
            'courses' => Course::orderBy('name')->get()->map(fn ($c) => $c->only(['id', 'name', 'teacher_id', 'billing', 'package_size', 'charge_absent', 'starts_on', 'ends_on', 'active']) + ($prices ? ['price' => $c->price] : []))->all(),
            'students' => Student::orderBy('name')->get()->filter(fn ($s) => $can['students.view'] || $can['students.manage'] || in_array($s->id, $names))
                ->map(fn ($s) => $can['students.view'] || $can['students.manage']
                    ? $s->only(['id', 'name', 'phone', 'birth_date', 'address', 'guardian', 'guardian_job', 'guardian_phone', 'gender', 'grade', 'notes', 'active'])
                    : ['id' => $s->id, 'name' => $s->name, 'active' => $s->active] + ($money ? ['phone' => $s->phone] : []))->values()->all(),
            'enrollments' => $enrollments->map(fn ($e) => ['student' => $e->student_id, 'course' => $e->course_id, 'joined_on' => $e->joined_on, 'due_on' => $e->due_on, 'left_on' => $e->left_on, 'total' => $e->sessions_total, 'attended' => $e->sessions_attended]
                + ($prices ? ['price' => $e->price] : []) + ($money ? ['adjustment' => $e->adjustment, 'paid' => $e->paid, 'open' => $e->open] : []))->all(),
            'sessions' => $sessions->map(fn ($s) => $s->only(['id', 'course_id', 'room_id', 'teacher_id', 'type', 'date', 'starts_at', 'ends_at', 'status', 'note']) + (isset($seen[$s->id]) ? ['seen' => $seen[$s->id]] : []))->values()->all(),
            'payments' => $money ? Payment::valid()->where('paid_on', '>=', $year)->orderByDesc('paid_on')->orderByDesc('id')->get()->map(fn ($p) => ['id' => $p->id, 'student' => $p->student_id, 'course' => $p->course_id, 'amount' => $p->amount, 'method' => $p->method, 'paid_on' => $p->paid_on, 'note' => $p->note, 'payer_account' => $p->payer_account, 'when' => $dates[$p->id] ?? null])->all() : [],
            'balances' => $can['payouts.view'] ? $this->finance->teacherBalances()->map(fn ($r) => ['teacher' => $r->teacher_id, 'course' => $r->course_id, 'sessions' => $r->sessions, 'earned' => $r->earned, 'paid' => $r->paid])->all() : [],
            'payouts' => $can['payouts.view'] ? Payout::valid()->where('paid_on', '>=', $year)->orderByDesc('paid_on')->orderByDesc('id')->get()->map(fn ($p) => $p->only(['id', 'teacher_id', 'course_id', 'month', 'amount', 'method', 'paid_on', 'note']))->all() : [],
            'expenses' => $can['expenses.manage'] ? Expense::where('spent_on', '>=', $year)->orderByDesc('spent_on')->orderByDesc('id')->get()->map(fn ($x) => $x->only(['id', 'title', 'category', 'amount', 'spent_on']))->all() : [],
            'reports' => $reports,
        ];
    }
}
