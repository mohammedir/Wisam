<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/** العمليات المشتركة بين صفحات النظام والمزامنة، حتى تُحسب بالطريقة نفسها. */
class Operations
{
    public function __construct(private Finance $finance) {}

    public function pay(Enrollment $enrollment, array $data, int $user): Payment
    {
        $course = Course::findOrFail($enrollment->course_id);
        // اسم الحساب يُحفظ فقط مع طرق الدفع التي تحتاجه، مثل التحويل البنكي
        $data['payer_account'] = in_array($data['method'], Lists::accounts(), true) ? ($data['payer_account'] ?? null) : null;

        return Payment::create($data + [
            'student_id' => $enrollment->student_id, 'course_id' => $course->id, 'teacher_id' => $course->teacher_id,
            'teacher_share' => $this->finance->teacherShare($course, (float) $data['amount']), 'user_id' => $user,
        ]);
    }

    /**
     * @param int[] $present أرقام الطلاب الحاضرين، والبقية غائبون
     * @param int[]|null $known الطلاب الظاهرون لمن سجّل الحضور، حتى لا يُحسب غائباً من أُضيف أثناء انقطاعه
     */
    public function attendance(ClassSession $session, array $present, ?array $known = null): void
    {
        DB::transaction(function () use ($session, $present, $known) {
            foreach ($session->roster() as $student) {
                if ($known !== null && ! in_array($student->id, $known, true)) {
                    continue;
                }
                Attendance::updateOrCreate(
                    ['class_session_id' => $session->id, 'student_id' => $student->id],
                    ['course_id' => $session->course_id, 'present' => in_array($student->id, $present, true)]
                );
            }
            if ($session->status !== 'done') {
                // يُثبَّت أجر الحصة وقت إقامتها
                $course = $session->course;
                $session->update(['status' => 'done', 'teacher_fee' => $course->teacher_pay === 'session' ? $course->teacher_pay_value : 0]);
            }
        });
    }
}
