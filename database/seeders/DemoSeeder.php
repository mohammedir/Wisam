<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Room;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\Finance;
use Illuminate\Database\Seeder;

/** بيانات نموذجية للتجربة فقط. لا تعمل إذا كانت في النظام دورات. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Course::query()->exists()) {
            return;
        }
        $finance = new Finance;
        $today = date('Y-m-d');
        $start = shift_date($today, '-60 day');
        $rooms = array_map(fn ($r) => Room::create(['name' => $r[0], 'capacity' => $r[1], 'active' => true]), [['القاعة 1', 12], ['القاعة 2', 10], ['القاعة 3', 20]]);
        $teachers = array_map(fn ($t) => Teacher::create(['name' => $t[0], 'phone' => '555 0100', 'monthly_salary' => $t[1], 'active' => true]), [['أحمد السالم', 0], ['منى الحربي', 0], ['خالد يوسف', 3000]]);
        // الاسم، المدرس، نظام الرسوم، السعر، حجم الباقة، أجر المدرس، القيمة، الأيام، من، إلى، القاعة
        $plan = [
            ['إنجليزي محادثة', 0, 'monthly', 400, null, 'percent', 40, [6, 2], '16:00', '17:30', 0],
            ['رياضيات ثالث متوسط', 1, 'session', 60, null, 'session', 90, [0, 3], '17:00', '18:00', 1],
            ['فيزياء أول ثانوي', 2, 'package', 480, 8, 'salary', 0, [1, 4], '18:00', '19:30', 0],
            ['مهارات الحاسب', 0, 'full', 900, null, 'session', 120, [2, 5], '18:00', '20:00', 2],
        ];
        $names = ['ريم عادل', 'عمر فهد', 'لينا سامي', 'يوسف ماجد', 'نورة خالد', 'زياد حسن', 'هند طارق', 'سلمان راشد', 'جود إبراهيم', 'فارس علي', 'سارة ناصر', 'مازن وليد'];
        $students = array_map(fn ($n) => Student::create(['name' => $n, 'grade' => 'أول ثانوي', 'guardian' => 'ولي أمر '.explode(' ', $n)[0], 'phone' => '555 0101', 'active' => true]), $names);

        foreach ($plan as $i => $p) {
            $course = Course::create([
                'name' => $p[0], 'teacher_id' => $teachers[$p[1]]->id, 'billing' => $p[2], 'price' => $p[3], 'package_size' => $p[4],
                'charge_absent' => $p[2] === 'package', 'teacher_pay' => $p[5], 'teacher_pay_value' => $p[6], 'starts_on' => $start, 'active' => true,
            ]);
            $mine = array_values(array_filter($students, fn ($s, $k) => ($k + $i) % 2 === 0 || $k % 4 === $i, ARRAY_FILTER_USE_BOTH));
            foreach ($mine as $s) {
                Enrollment::create(['course_id' => $course->id, 'student_id' => $s->id, 'price' => $p[3], 'joined_on' => $start]);
            }
            for ($d = $start; $d <= shift_date($today, '+21 day'); $d = shift_date($d, '+1 day')) {
                if (! in_array((int) date('w', strtotime($d)), $p[7], true)) {
                    continue;
                }
                $done = $d < $today;
                $session = ClassSession::create([
                    'course_id' => $course->id, 'room_id' => $rooms[$p[10]]->id, 'teacher_id' => $course->teacher_id, 'type' => 'normal', 'date' => $d,
                    'starts_at' => $p[8], 'ends_at' => $p[9], 'status' => $done ? 'done' : 'planned', 'teacher_fee' => $done && $p[5] === 'session' ? $p[6] : 0,
                ]);
                foreach ($done ? $mine : [] as $k => $s) {
                    Attendance::create(['class_session_id' => $session->id, 'course_id' => $course->id, 'student_id' => $s->id, 'present' => ($session->id * 3 + $k * 5) % 8 !== 0]);
                }
            }
            foreach ($finance->balances(null, $course->id) as $k => $e) {
                foreach ([50, 5] as $n => $ago) {
                    $amount = round($e->due * ($k % 3 === 0 && $n ? 0 : 0.5), 2);
                    if ($amount > 0) {
                        Payment::create([
                            'student_id' => $e->student_id, 'course_id' => $course->id, 'teacher_id' => $course->teacher_id, 'amount' => $amount,
                            'teacher_share' => $finance->teacherShare($course, $amount), 'method' => $k % 2 ? 'transfer' : 'cash', 'paid_on' => shift_date($today, "-$ago day"),
                        ]);
                    }
                }
            }
        }
        foreach ($finance->teacherBalances() as $r) {
            Payout::create(['teacher_id' => $r->teacher_id, 'course_id' => $r->course_id, 'amount' => round($r->balance * 0.6), 'method' => 'transfer', 'paid_on' => shift_date($today, '-3 day')]);
        }
        $last = substr(shift_date(date('Y-m-01'), '-1 day'), 0, 7);
        Payout::create(['teacher_id' => $teachers[2]->id, 'month' => $last, 'amount' => 3000, 'method' => 'transfer', 'paid_on' => date('Y-m-01')]);
        Expense::create(['title' => 'إيجار المقر', 'category' => 'إيجار', 'amount' => 2500, 'spent_on' => date('Y-m-01')]);
        Expense::create(['title' => 'فاتورة الكهرباء', 'category' => 'كهرباء وماء', 'amount' => 320, 'spent_on' => date('Y-m-01')]);
    }
}
