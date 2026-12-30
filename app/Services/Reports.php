<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Student;

/** يبني أقسام التقارير مرة واحدة، وتُعرض بعدها في Excel أو في صفحة الطباعة. */
class Reports
{
    public const PARTS = [
        'summary' => 'الملخص والأرباح', 'courses' => 'أرباح الدورات', 'payments' => 'مدفوعات الطلاب', 'dues' => 'الرسوم المستحقة على الطلاب', 'payouts' => 'المدفوع للمدرسين',
        'balances' => 'مستحقات المدرسين', 'expenses' => 'المصروفات', 'sessions' => 'سجل الحصص', 'attendance' => 'حضور الطلاب', 'hours' => 'ساعات العمل',
    ];

    public const PRESETS = [
        'full' => ['التقرير الشامل', 'كل ما يخص عمل المركز، مناسب للمسؤول', ['summary', 'courses', 'payments', 'dues', 'payouts', 'balances', 'expenses', 'sessions', 'attendance', 'hours']],
        'finance' => ['التقرير المالي', 'الأرباح والمدفوعات والمصروفات فقط', ['summary', 'courses', 'payments', 'dues', 'payouts', 'balances', 'expenses']],
        'work' => ['تقرير سير العمل', 'الحصص والحضور وساعات العمل، بلا مبالغ', ['sessions', 'attendance', 'hours']],
        'students' => ['تقرير الطلاب', 'مدفوعات الطلاب وما عليهم وحضورهم', ['payments', 'dues', 'attendance']],
        'teachers' => ['تقرير المدرسين', 'ما للمدرسين وما استلموه وساعاتهم', ['balances', 'payouts', 'hours']],
    ];

    private ?array $report = null;

    public function __construct(private Finance $finance) {}

    public function build(array $parts, string $from, string $to): array
    {
        $this->report = null;
        $sign = config('center.currencies')[\App\Models\Setting::get('currency', 'SAR')][1];
        $sheets = [];
        foreach (array_keys(self::PARTS) as $part) {
            if (in_array($part, $parts, true)) {
                $now = in_array($part, ['dues', 'balances'], true);
                $sheets[] = ['name' => self::PARTS[$part], 'title' => self::PARTS[$part], 'note' => $now ? 'الأرصدة حتى اليوم' : 'من '.ar_date($from).' إلى '.ar_date($to), 'blocks' => $this->$part($from, $to, " ($sign)")];
            }
        }

        return $sheets;
    }

    private function report(string $from, string $to): array
    {
        return $this->report ??= $this->finance->report($from, $to);
    }

    private function summary($from, $to, $s): array
    {
        $r = $this->report($from, $to);
        $m = fn ($v) => ['v' => (float) $v, 't' => 'money'];
        $i = fn ($v) => ['v' => $v, 't' => 'int'];
        $best = $r['courses']->first();
        $rows = [
            ['صافي الربح'.$s, $m($r['net'])], ['المحصّل من الطلاب'.$s, $m($r['revenue'])], ['المدفوع للمدرسين'.$s, $m($r['payouts'])], ['المصروفات'.$s, $m($r['expenses'])],
            ['رسوم باقية على الطلاب حتى اليوم'.$s, $m($this->finance->balances()->sum(fn ($e) => max(0, $e->balance)))],
            ['مستحقات باقية للمدرسين حتى اليوم'.$s, $m($this->finance->teacherBalances()->sum(fn ($b) => max(0, $b->balance)))],
            ['الحصص المقامة', $i($r['sessions'])], ['ساعات العمل', ['v' => $r['hours'], 't' => 'hours']], ['الطلاب النشطون حالياً', $i(Student::where('active', true)->count())],
            ['طلاب جدد في الفترة', $i(Student::whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])->count())], ['الدورة الأكثر ربحاً', ['v' => $best ? $best->name : '—', 't' => 'text']],
        ];
        $blocks = [['heading' => 'أهم الأرقام', 'columns' => [['البند', 'text'], ['القيمة', 'money']], 'rows' => $rows]];
        if (count($r['months']) > 1) {
            $months = [];
            foreach ($r['months'] as $name => $x) {
                $months[] = [month_name($name), $x['in'], $x['out'], $x['in'] - $x['out']];
            }
            $blocks[] = ['heading' => 'الدخل والصرف بالشهر', 'columns' => [['الشهر', 'text'], ['الدخل'.$s, 'money', true], ['الصرف'.$s, 'money', true], ['الصافي'.$s, 'money', true]], 'rows' => $months];
        }

        return $blocks;
    }

    private function courses($from, $to, $s): array
    {
        return [['columns' => [['الدورة', 'text'], ['المدرس', 'text'], ['نظام الرسوم', 'text'], ['المحصّل'.$s, 'money', true], ['مستحق المدرس'.$s, 'money', true], ['صُرف للمدرس'.$s, 'money', true], ['الربح'.$s, 'money', true], ['الحصص', 'int', true], ['الساعات', 'hours', true]],
            'rows' => $this->report($from, $to)['courses']->map(fn ($c) => [$c->name, $c->teacher, config('center.billing')[$c->billing], $c->revenue, $c->cost, $c->paid, $c->profit, $c->sessions, $c->hours])->values()->all()]];
    }

    private function payments($from, $to, $s): array
    {
        $dates = $this->finance->paymentDates();
        $rows = Payment::valid()->with(['student', 'course', 'user'])->whereBetween('paid_on', [$from, $to])->orderBy('paid_on')->orderBy('id')->get();

        return [['columns' => [['رقم الإيصال', 'int'], ['التاريخ', 'date'], ['الطالب', 'text'], ['الدورة', 'text'], ['المبلغ'.$s, 'money', true], ['الطريقة', 'text'], ['محوَّل من حساب', 'text'], ['موعد الاستحقاق', 'date'], ['أيام التأخير', 'int'], ['المستلم', 'text'], ['ملاحظة', 'text']],
            'rows' => $rows->map(fn ($p) => [$p->id, $p->paid_on, $p->student->name, $p->course->name, $p->amount, Lists::name('methods', $p->method), $p->payer_account, $dates[$p->id]['due'] ?? null, $dates[$p->id]['days'] ?? null, $p->user?->name, $p->note])->values()->all()]];
    }

    private function dues($from, $to, $s): array
    {
        $rows = $this->finance->balances()->filter(fn ($e) => $e->balance > 0)->sortByDesc('balance');

        return [['columns' => [['الطالب', 'text'], ['رقم التواصل', 'text'], ['الدورة', 'text'], ['المستحق'.$s, 'money', true], ['المدفوع'.$s, 'money', true], ['المتبقي'.$s, 'money', true], ['موعد الاستحقاق', 'date'], ['أيام التأخير', 'int']],
            'rows' => $rows->map(fn ($e) => [$e->student->name, $e->student->phone, $e->course->name, $e->due, $e->paid, $e->balance, $e->next_due, $e->late_days])->values()->all()]];
    }

    private function payouts($from, $to, $s): array
    {
        $rows = Payout::valid()->with(['teacher', 'course'])->whereBetween('paid_on', [$from, $to])->orderBy('paid_on')->orderBy('id')->get();

        return [['columns' => [['التاريخ', 'date'], ['المدرس', 'text'], ['عن', 'text'], ['المبلغ'.$s, 'money', true], ['الطريقة', 'text'], ['ملاحظة', 'text']],
            'rows' => $rows->map(fn ($p) => [$p->paid_on, $p->teacher->name, $p->course ? $p->course->name : 'راتب '.month_name($p->month), $p->amount, Lists::name('methods', $p->method), $p->note])->values()->all()]];
    }

    private function balances($from, $to, $s): array
    {
        return [['columns' => [['المدرس', 'text'], ['الدورة', 'text'], ['الحصص', 'int', true], ['المستحق'.$s, 'money', true], ['المدفوع'.$s, 'money', true], ['المتبقي'.$s, 'money', true]],
            'rows' => $this->finance->teacherBalances()->map(fn ($r) => [$r->teacher->name, $r->course->name, $r->sessions, $r->earned, $r->paid, $r->balance])->values()->all()]];
    }

    private function expenses($from, $to, $s): array
    {
        $rows = Expense::whereBetween('spent_on', [$from, $to])->orderBy('spent_on')->get();
        $groups = [];
        foreach ($rows->groupBy('category') as $name => $g) {
            $groups[] = [$name, $g->count(), $g->sum('amount')];
        }
        $blocks = [['heading' => 'كل المصروفات', 'columns' => [['التاريخ', 'date'], ['البيان', 'text'], ['التصنيف', 'text'], ['المبلغ'.$s, 'money', true]], 'rows' => $rows->map(fn ($x) => [$x->spent_on, $x->title, $x->category, $x->amount])->values()->all()]];
        if ($groups) {
            array_unshift($blocks, ['heading' => 'بحسب التصنيف', 'columns' => [['التصنيف', 'text'], ['العدد', 'int', true], ['المبلغ'.$s, 'money', true]], 'rows' => $groups]);
        }

        return $blocks;
    }

    private function sessions($from, $to): array
    {
        $rows = ClassSession::with(['course', 'room', 'teacher'])->whereBetween('date', [$from, $to])->orderBy('date')->orderBy('starts_at')->get();
        $seen = Attendance::whereIn('class_session_id', $rows->where('status', 'done')->pluck('id')->all())->selectRaw('class_session_id, COUNT(*) as total, SUM(CASE WHEN present = 1 THEN 1 ELSE 0 END) as attended')->groupBy('class_session_id')->get()->keyBy('class_session_id');
        $status = ['planned' => 'لم يُسجَّل حضورها', 'done' => 'أُقيمت', 'cancelled' => 'ملغاة'];

        return [['columns' => [['التاريخ', 'date'], ['اليوم', 'text'], ['من', 'text'], ['إلى', 'text'], ['الدورة', 'text'], ['القاعة', 'text'], ['المدرس', 'text'], ['الحالة', 'text'], ['الحاضرون', 'int'], ['المسجلون', 'int'], ['الساعات', 'hours']],
            'rows' => $rows->map(fn ($x) => [$x->date, day_name($x->date), time12($x->starts_at), time12($x->ends_at), $x->course->name, $x->room->name, $x->teacher->name, $x->date > date('Y-m-d') && $x->status === 'planned' ? 'قادمة' : $status[$x->status],
                $seen->get($x->id)?->attended, $seen->get($x->id)?->total, round($x->minutes() / 60, 2)])->values()->all()]];
    }

    private function attendance($from, $to): array
    {
        $ids = ClassSession::where('status', 'done')->whereBetween('date', [$from, $to])->get()->pluck('id')->all();
        $rows = Attendance::whereIn('class_session_id', $ids)->selectRaw('student_id, course_id, COUNT(*) as total, SUM(CASE WHEN present = 1 THEN 1 ELSE 0 END) as attended')->groupBy('student_id', 'course_id')->with(['student', 'course'])->get()
            ->sortBy(fn ($a) => $a->student->name.$a->course->name);

        return [['columns' => [['الطالب', 'text'], ['الدورة', 'text'], ['عدد الحصص', 'int', true], ['حضر', 'int', true], ['غاب', 'int', true], ['نسبة الحضور', 'percent']],
            'rows' => $rows->map(fn ($a) => [$a->student->name, $a->course->name, (int) $a->total, (int) $a->attended, $a->total - $a->attended, $a->attended / $a->total])->values()->all()]];
    }

    private function hours($from, $to): array
    {
        $r = $this->report($from, $to);
        $list = function ($items) {
            $rows = [];
            foreach ($items as $name => $h) {
                $rows[] = [$name, $h];
            }

            return $rows;
        };
        $days = [];
        foreach (weekdays() as $d => $name) {
            $days[] = [$name, round(array_sum($r['peak'][$d] ?? []), 1)];
        }

        return [
            ['heading' => 'ساعات كل قاعة', 'columns' => [['القاعة', 'text'], ['الساعات', 'hours', true]], 'rows' => $list($r['by_room'])],
            ['heading' => 'ساعات كل مدرس', 'columns' => [['المدرس', 'text'], ['الساعات', 'hours', true]], 'rows' => $list($r['by_teacher'])],
            ['heading' => 'ساعات كل يوم', 'columns' => [['اليوم', 'text'], ['الساعات', 'hours', true]], 'rows' => $r['sessions'] ? $days : []],
        ];
    }
}
