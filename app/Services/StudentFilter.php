<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;

/** البحث المتقدم في الطلاب، ويُستخدم في الصفحة وفي التصدير معاً. */
class StudentFilter
{
    public const MONTHS = [1 => 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    public const SORTS = ['name' => 'الاسم', 'newest' => 'الأحدث تسجيلاً', 'youngest' => 'الأصغر سناً', 'oldest' => 'الأكبر سناً'];

    /** القيم الصالحة فقط من طلب المستخدم. */
    public function read(Request $request, User $user): array
    {
        $text = fn ($k) => is_string($request->input($k)) ? mb_substr(trim($request->input($k)), 0, 100) : '';
        $number = function ($k, int $min, int $max) use ($text) {
            $n = strtr($text($k), array_combine(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'], range(0, 9)));

            return ctype_digit($n) && $n >= $min && $n <= $max ? (int) $n : null;
        };
        $day = fn ($k) => preg_match('/^\d{4}-\d\d-\d\d$/', $text($k)) ? $text($k) : null;
        $f = [
            'q' => $text('q'), 'address' => $text('address'), 'job' => $text('job'), 'grade' => $text('grade'),
            'year_from' => $number('year_from', 1900, 2100), 'year_to' => $number('year_to', 1900, 2100), 'month' => $number('month', 1, 12), 'day' => $number('day', 1, 31),
            'age_from' => $number('age_from', 1, 99), 'age_to' => $number('age_to', 1, 99),
            'course' => $number('course', 1, PHP_INT_MAX), 'since' => $day('since'), 'until' => $day('until'),
            'gender' => array_key_exists($text('gender'), config('center.genders')) ? $text('gender') : null,
            'owing' => $request->boolean('owing') && $user->can('payments.view') ? 1 : null,
            'status' => in_array($text('status'), ['archived', 'all'], true) ? $text('status') : null,
            'sort' => array_key_exists($text('sort'), self::SORTS) && $text('sort') !== 'name' ? $text('sort') : null,
        ];
        if ($f['year_from'] && $f['year_to'] && $f['year_from'] > $f['year_to']) {
            [$f['year_from'], $f['year_to']] = [$f['year_to'], $f['year_from']];
        }

        if ($f['age_from'] && $f['age_to'] && $f['age_from'] > $f['age_to']) {
            [$f['age_from'], $f['age_to']] = [$f['age_to'], $f['age_from']];
        }

        return array_filter($f, fn ($v) => $v !== null && $v !== '');
    }

    public function query(array $f)
    {
        $like = fn ($v) => '%'.addcslashes($v, '%_\\').'%';
        $query = Student::with('enrollments.course');
        if (($f['status'] ?? '') !== 'all') {
            $query->where('active', ! isset($f['status']));
        }
        if (isset($f['q'])) {
            $query->where(fn ($w) => $w->where('name', 'like', $like($f['q']))->orWhere('phone', 'like', $like($f['q']))->orWhere('guardian', 'like', $like($f['q']))->orWhere('guardian_phone', 'like', $like($f['q'])));
        }
        foreach (['address' => 'address', 'job' => 'guardian_job', 'grade' => 'grade'] as $key => $column) {
            if (isset($f[$key])) {
                $query->where($column, 'like', $like($f[$key]));
            }
        }
        if (isset($f['gender'])) {
            $query->where('gender', $f['gender']);
        }
        if (isset($f['year_from'])) {
            $query->where('birth_date', '>=', $f['year_from'].'-01-01');
        }
        if (isset($f['year_to'])) {
            $query->where('birth_date', '<=', $f['year_to'].'-12-31');
        }
        if (isset($f['age_from'])) {
            $query->where('birth_date', '<=', shift_date(date('Y-m-d'), '-'.$f['age_from'].' year'));
        }
        if (isset($f['age_to'])) {
            $query->where('birth_date', '>', shift_date(date('Y-m-d'), '-'.($f['age_to'] + 1).' year'));
        }
        if (isset($f['month'])) {
            $query->whereMonth('birth_date', $f['month']);
        }
        if (isset($f['day'])) {
            $query->whereDay('birth_date', $f['day']);
        }
        if (isset($f['course'])) {
            $query->whereIn('id', Enrollment::where('course_id', $f['course'])->whereNull('left_on')->pluck('student_id')->all());
        }
        if (isset($f['since'])) {
            $query->where('created_at', '>=', $f['since'].' 00:00:00');
        }
        if (isset($f['until'])) {
            $query->where('created_at', '<=', $f['until'].' 23:59:59');
        }
        if (isset($f['owing'])) {
            $query->whereIn('id', app(Finance::class)->balances(null, $f['course'] ?? null)->filter(fn ($e) => $e->balance > 0)->pluck('student_id')->unique()->values()->all());
        }

        return $this->sort($query, $f);
    }

    public function sort($query, array $f)
    {
        match ($f['sort'] ?? 'name') {
            'newest' => $query->orderByDesc('created_at'), 'youngest' => $query->orderByDesc('birth_date'),
            'oldest' => $query->orderByRaw('birth_date IS NULL')->orderBy('birth_date'), default => null,
        };

        return $query->orderBy('name')->orderBy('id');
    }

    /** وصف البحث بالعربية، يظهر في الصفحة وفي رأس ملف Excel. */
    public function describe(array $f): array
    {
        $years = isset($f['year_from'], $f['year_to']) ? ($f['year_from'] === $f['year_to'] ? 'مواليد سنة '.$f['year_from'] : 'مواليد '.$f['year_from'].' إلى '.$f['year_to'])
            : (isset($f['year_from']) ? 'مواليد '.$f['year_from'].' وما بعدها' : (isset($f['year_to']) ? 'مواليد '.$f['year_to'].' وما قبلها' : null));

        $ages = isset($f['age_from'], $f['age_to']) ? ($f['age_from'] === $f['age_to'] ? 'العمر '.$f['age_from'].' سنة' : 'العمر من '.$f['age_from'].' إلى '.$f['age_to'].' سنة')
            : (isset($f['age_from']) ? 'العمر '.$f['age_from'].' سنة فأكثر' : (isset($f['age_to']) ? 'العمر حتى '.$f['age_to'].' سنة' : null));

        return array_values(array_filter([
            isset($f['q']) ? 'بحث: '.$f['q'] : null, $years, $ages, isset($f['gender']) ? 'الجنس: '.config('center.genders')[$f['gender']] : null, isset($f['month']) ? 'شهر الميلاد '.self::MONTHS[$f['month']] : null, isset($f['day']) ? 'يوم الميلاد '.$f['day'] : null,
            isset($f['course']) ? 'دورة '.(Course::find($f['course'])?->name ?? '—') : null, isset($f['address']) ? 'السكن: '.$f['address'] : null, isset($f['job']) ? 'مهنة ولي الأمر: '.$f['job'] : null,
            isset($f['grade']) ? 'الصف: '.$f['grade'] : null, isset($f['since']) ? 'سُجّل من '.ar_date($f['since']) : null, isset($f['until']) ? 'سُجّل حتى '.ar_date($f['until']) : null,
            isset($f['owing']) ? 'عليهم رسوم' : null, ['archived' => 'المؤرشفون فقط', 'all' => 'النشطون والمؤرشفون'][$f['status'] ?? ''] ?? null,
        ]));
    }
}
