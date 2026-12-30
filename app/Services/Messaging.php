<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;

/** تجهيز قائمة من ستُرسل إليهم الرسائل. الإرسال نفسه يتم من واتساب أو من شريحة الجوال. */
class Messaging
{
    public function __construct(private StudentFilter $filter, private Finance $finance) {}

    public static function dial(): ?string
    {
        $dial = (string) Setting::get('dial', '');

        return isset(config('center.dials')[$dial]) ? $dial : null;
    }

    /** الرقم بالصيغة الدولية بلا + ، أو null إن كان غير صالح. */
    public static function number(?string $raw, string $dial): ?string
    {
        $raw = strtr((string) $raw, array_combine(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'], array_map('strval', range(0, 9))));
        // عند كتابة رقمين في الخانة يُستخدم الأول
        $first = trim(preg_split('/[\/,،;|\n]/u', trim($raw))[0]);
        $digits = preg_replace('/\D/', '', $first);
        if (str_starts_with($first, '+')) {
            $number = $digits;
        } elseif (str_starts_with($digits, '00')) {
            $number = substr($digits, 2);
        } elseif (str_starts_with($digits, $dial) && strlen($digits) >= strlen($dial) + 8) {
            $number = $digits;
        } else {
            $local = ltrim($digits, '0');
            $number = strlen($local) >= 7 ? $dial.$local : '';
        }
        // مثل ‎+966 050…: الصفر المحلي لا يُكتب بعد مفتاح الدولة
        if (str_starts_with($number, $dial.'0')) {
            $number = $dial.ltrim(substr($number, strlen($dial)), '0');
        }

        return strlen($number) >= 10 && strlen($number) <= 15 ? $number : null;
    }

    public function people(array $f, User $user, string $dial, ?int $only = null): array
    {
        $students = $only ? Student::with('enrollments.course')->where('id', $only)->get() : $this->filter->query($f)->get();
        $money = $user->can('payments.view');
        $course = isset($f['course']) ? Course::find($f['course']) : null;
        $owed = $money ? $this->finance->balances($only, $course?->id)->filter(fn ($e) => $e->balance > 0)->groupBy('student_id') : collect();

        return $students->map(function ($s) use ($dial, $course, $owed, $money) {
            $debts = $owed->get($s->id) ?? collect();
            $in = $s->enrollments->filter(fn ($e) => ! $e->left_on);
            $due = $debts->map(fn ($e) => $e->next_due)->filter()->all();
            $names = $course ? $course->name : implode('، ', $in->map(fn ($e) => $e->course->name)->all());

            return [
                'id' => $s->id, 'name' => $s->name, 'phone' => $s->phone, 'guardian_phone' => $s->guardian_phone,
                'to' => self::number($s->phone, $dial), 'guardian_to' => self::number($s->guardian_phone, $dial),
                'in' => array_values($in->map(fn ($e) => $e->course_id)->all()), 'course' => $names,
                // اسم الدورات التي عليها الرسوم، ويُستخدم عندما تذكر الرسالة المبلغ
                'owed_course' => $course ? $course->name : implode('، ', $debts->map(fn ($e) => $e->course->name)->all()),
                'amount' => $money && $debts->isNotEmpty() ? $this->plain(money($debts->sum('balance'))) : '',
                'due' => $due ? ar_date(min($due)) : '',
            ];
        })->values()->all();
    }

    /** الدورات التي يمكن الإعلان عنها. */
    public function offers(): array
    {
        return Course::with('teacher')->where('active', true)->orderBy('name')->get()->map(fn ($c) => [
            'id' => $c->id, 'name' => $c->name, 'teacher' => $c->teacher->name, 'from' => $c->starts_on >= date('Y-m-d') ? ar_date($c->starts_on, true) : '',
            'price' => $c->price > 0 ? $this->plain(money($c->price)).(['monthly' => ' شهرياً', 'session' => ' للحصة', 'package' => ' لكل '.$c->package_size.' حصص'][$c->billing] ?? '') : '',
        ])->values()->all();
    }

    private function plain(string $text): string
    {
        return str_replace(["\u{2066}", "\u{2069}"], '', $text);
    }
}
