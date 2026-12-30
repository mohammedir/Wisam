<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Teacher;

/** كل حسابات الرسوم ومستحقات المدرسين والأرباح في مكان واحد. */
class Finance
{
    public function __construct(private Installments $installments = new Installments) {}

    /**
     * المستحق والمدفوع والمتبقي لكل تسجيل.
     * تُحسب المستحقات مباشرة من الحضور والتواريخ، فلا حاجة لإصدار فواتير يدوياً.
     */
    public function balances(?int $student = null, ?int $course = null)
    {
        $scope = fn ($q) => $q->when($student, fn ($q) => $q->where('student_id', $student))->when($course, fn ($q) => $q->where('course_id', $course));
        $key = fn ($r) => $r->course_id.'-'.$r->student_id;

        $courses = Course::whereIn('billing', ['session', 'package'])->when($course, fn ($q) => $q->where('id', $course))->get()->keyBy('id');
        $all = $scope(Attendance::query())->selectRaw('course_id, student_id, COUNT(*) as total, SUM(CASE WHEN present = 1 THEN 1 ELSE 0 END) as attended')
            ->groupBy('course_id', 'student_id')->get()->keyBy($key);
        $paid = $scope(Payment::valid())->get()->groupBy($key);
        // تواريخ الحصص المحتسبة، لازمة لمواعيد الاستحقاق بالحصة أو بالباقة
        $days = $courses->isEmpty() ? collect() : ClassSession::where('status', 'done')->whereIn('course_id', $courses->pluck('id')->all())->get()->pluck('date', 'id');
        $dates = [];
        foreach ($courses->isEmpty() ? [] : $scope(Attendance::whereIn('course_id', $courses->pluck('id')->all()))->get() as $a) {
            if ($a->present || $courses->get($a->course_id)->charge_absent) {
                $dates[$key($a)][] = $days->get($a->class_session_id) ?? date('Y-m-d');
            }
        }

        return $scope(Enrollment::with(['course', 'student']))->get()->map(function ($e) use ($all, $paid, $dates, $key) {
            $row = $all->get($key($e));
            $mine = $paid->get($key($e)) ?? collect();
            $e->sessions_total = (int) ($row->total ?? 0);
            $e->sessions_attended = (int) ($row->attended ?? 0);
            $e->due = $this->due($e, $e->course->charge_absent ? $e->sessions_total : $e->sessions_attended);
            $e->paid = round((float) $mine->sum('amount'), 3);
            $e->balance = round($e->due - $e->paid, 3);

            $on = $dates[$key($e)] ?? [];
            sort($on);
            $plan = $this->installments->settle($this->installments->charges($e, $on, $e->course->billing === 'monthly' ? $this->charged($e) : 0), max(0, -$e->adjustment), $mine);
            $e->open = $plan['open'];
            $e->payment_dates = $plan['late'];
            $e->next_due = $plan['open'][0][0] ?? null;
            $e->late_days = $e->next_due ? max(0, $this->installments->days($e->next_due, date('Y-m-d'))) : 0;

            return $e;
        });
    }

    /** أشهر الاشتراك المحتسبة حتى اليوم أو حتى خروج الطالب أو انتهاء الدورة. */
    private function charged(Enrollment $e): int
    {
        return $this->months($e->joined_on, min(array_filter([date('Y-m-d'), $e->left_on, $e->course->ends_on])));
    }

    /** موعد كل دفعة وأيام تأخرها: رقم الدفعة ثم [due, days]. */
    public function paymentDates(?int $student = null, ?int $course = null): array
    {
        $all = [];
        foreach ($this->balances($student, $course) as $e) {
            $all += $e->payment_dates;
        }

        return $all;
    }

    public function due(Enrollment $e, int $units): float
    {
        $course = $e->course;
        $total = match ($course->billing) {
            'session' => $units * $e->price,
            'monthly' => $this->charged($e) * $e->price,
            'package' => max(1, (int) ceil($units / max(1, (int) $course->package_size))) * $e->price,
            default => $e->price,
        };

        return round(max(0, $total + $e->adjustment), 3);
    }

    /** عدد أشهر الاشتراك التي بدأت، محسوبة من يوم التسجيل. */
    public function months(string $from, string $to): int
    {
        if ($to < $from) {
            return 0;
        }
        $months = ((int) substr($to, 0, 4) - (int) substr($from, 0, 4)) * 12 + (int) substr($to, 5, 2) - (int) substr($from, 5, 2);
        $day = min((int) substr($from, 8, 2), (int) date('t', strtotime($to)));

        return $months + ((int) substr($to, 8, 2) >= $day ? 1 : 0);
    }

    /** حصة المدرس من دفعة طالب، وتُثبَّت مع الدفعة حتى لا تتأثر بتغيير النسبة لاحقاً. */
    public function teacherShare(Course $course, float $amount): float
    {
        return $course->teacher_pay === 'percent' ? round($amount * $course->teacher_pay_value / 100, 3) : 0;
    }

    /** المكتسب والمدفوع والمتبقي لكل مدرس في كل دورة. */
    public function teacherBalances(?int $teacher = null)
    {
        $scope = fn ($q) => $q->when($teacher, fn ($q) => $q->where('teacher_id', $teacher));
        $rows = [];
        $add = function ($items, string $field) use (&$rows) {
            foreach ($items as $i) {
                $k = $i->teacher_id.'-'.$i->course_id;
                $rows[$k] ??= ['teacher_id' => (int) $i->teacher_id, 'course_id' => (int) $i->course_id, 'earned' => 0.0, 'paid' => 0.0, 'sessions' => 0];
                $rows[$k][$field] += (float) $i->total;
                $rows[$k]['sessions'] += (int) ($i->number ?? 0);
            }
        };
        $add($scope(ClassSession::where('status', 'done'))->selectRaw('teacher_id, course_id, SUM(teacher_fee) as total, COUNT(*) as number')->groupBy('teacher_id', 'course_id')->get(), 'earned');
        $add($scope(Payment::valid())->selectRaw('teacher_id, course_id, SUM(teacher_share) as total')->groupBy('teacher_id', 'course_id')->get(), 'earned');
        $add($scope(Payout::valid()->whereNotNull('course_id'))->selectRaw('teacher_id, course_id, SUM(amount) as total')->groupBy('teacher_id', 'course_id')->get(), 'paid');

        $teachers = Teacher::all()->keyBy('id');
        $courses = Course::all()->keyBy('id');

        return collect($rows)->map(fn ($r) => (object) [
            ...$r, 'earned' => round($r['earned'], 3), 'paid' => round($r['paid'], 3), 'balance' => round($r['earned'] - $r['paid'], 3),
            'teacher' => $teachers->get($r['teacher_id']), 'course' => $courses->get($r['course_id']),
        ])->filter(fn ($r) => $r->earned > 0 || $r->paid > 0)->sortBy(fn ($r) => $r->teacher->name.$r->course->name)->values();
    }

    /** إحصائيات فترة: الإيراد والمصروف والأرباح، والدورات، وساعات العمل. */
    public function report(string $from, string $to): array
    {
        $payments = Payment::valid()->whereBetween('paid_on', [$from, $to])->get();
        $payouts = Payout::valid()->whereBetween('paid_on', [$from, $to])->get();
        $expenses = Expense::whereBetween('spent_on', [$from, $to])->get();
        $sessions = ClassSession::with(['room', 'teacher'])->where('status', 'done')->whereBetween('date', [$from, $to])->get();

        $months = [];
        for ($m = substr($from, 0, 7); $m <= substr($to, 0, 7); $m = substr(shift_date($m.'-01', '+1 month'), 0, 7)) {
            $months[$m] = ['in' => 0.0, 'out' => 0.0];
        }
        foreach ($payments as $p) {
            $months[substr($p->paid_on, 0, 7)]['in'] += $p->amount;
        }
        foreach ($payouts as $p) {
            $months[substr($p->paid_on, 0, 7)]['out'] += $p->amount;
        }
        foreach ($expenses as $x) {
            $months[substr($x->spent_on, 0, 7)]['out'] += $x->amount;
        }

        $courses = Course::with('teacher')->get()->map(function ($c) use ($payments, $sessions, $payouts) {
            $pay = $payments->where('course_id', $c->id);
            $held = $sessions->where('course_id', $c->id);
            $revenue = round($pay->sum('amount'), 3);
            $cost = round($pay->sum('teacher_share') + $held->sum('teacher_fee'), 3);

            return (object) [
                'id' => $c->id, 'name' => $c->name, 'teacher' => $c->teacher->name, 'billing' => $c->billing, 'revenue' => $revenue, 'cost' => $cost,
                'paid' => round($payouts->where('course_id', $c->id)->sum('amount'), 3), 'profit' => round($revenue - $cost, 3),
                'sessions' => $held->count(), 'hours' => round($held->sum(fn ($s) => $s->minutes()) / 60, 1),
            ];
        })->filter(fn ($c) => $c->revenue || $c->cost || $c->sessions || $c->paid)->sortByDesc('profit')->values();

        $hours = fn ($group) => $sessions->groupBy($group)->map(fn ($g) => round($g->sum(fn ($s) => $s->minutes()) / 60, 1))->sortDesc();
        // ساعات العمل لكل يوم وساعة، لمعرفة أوقات الذروة
        $peak = [];
        foreach ($sessions as $s) {
            $day = (int) date('w', strtotime($s->date));
            for ($h = intdiv(to_minutes($s->starts_at), 60); $h * 60 < to_minutes($s->ends_at); $h++) {
                $peak[$day][$h] = ($peak[$day][$h] ?? 0) + (min(to_minutes($s->ends_at), $h * 60 + 60) - max(to_minutes($s->starts_at), $h * 60)) / 60;
            }
        }
        $in = round($payments->sum('amount'), 3);
        $teachers = round($payouts->sum('amount'), 3);
        $other = round($expenses->sum('amount'), 3);

        return [
            'revenue' => $in, 'payouts' => $teachers, 'expenses' => $other, 'net' => round($in - $teachers - $other, 3),
            'months' => $months, 'courses' => $courses, 'sessions' => $sessions->count(), 'hours' => round($sessions->sum(fn ($s) => $s->minutes()) / 60, 1),
            'by_room' => $hours(fn ($s) => $s->room->name), 'by_teacher' => $hours(fn ($s) => $s->teacher->name), 'peak' => $peak,
            'by_category' => $expenses->groupBy('category')->map(fn ($g) => $g->sum('amount'))->sortDesc(),
        ];
    }
}
