<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Expense;
use App\Models\Payout;
use App\Models\Room;
use App\Models\Student;
use App\Models\SyncOperation;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** يستقبل العمليات المسجلة بلا إنترنت، ويطبقها بالترتيب مع فحص الصلاحيات والتعارض. */
class OfflineSync
{
    private const ABILITIES = [
        'student.create' => 'students.manage', 'student.update' => 'students.manage', 'enroll' => 'students.manage', 'payment' => 'payments.manage',
        'session.create' => 'schedule.manage', 'session.cancel' => 'schedule.manage', 'attendance' => 'attendance.manage', 'expense' => 'expenses.manage', 'payout' => 'payouts.manage',
    ];

    private const STUDENT = [
        'name' => 'required|string|max:150', 'phone' => 'required|string|max:40', 'birth_date' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'address' => 'nullable|string|max:200',
        'guardian' => 'nullable|string|max:150', 'guardian_job' => 'nullable|string|max:200', 'guardian_phone' => 'nullable|string|max:40', 'gender' => 'nullable|in:male,female', 'grade' => 'nullable|string|max:80', 'notes' => 'nullable|string|max:2000',
    ];

    public function __construct(private Scheduler $scheduler, private Operations $operations) {}

    /** نتيجة لكل عملية: done أو failed أو waiting (تنتظر عملية قبلها). */
    public function apply(array $op, User $user): array
    {
        $uuid = is_string($op['uuid'] ?? null) ? strtolower($op['uuid']) : '';
        $type = is_string($op['type'] ?? null) ? $op['type'] : '';
        $data = is_array($op['data'] ?? null) ? $op['data'] : [];
        if (! preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', $uuid) || ! isset(self::ABILITIES[$type])) {
            return ['uuid' => $uuid, 'state' => 'failed', 'message' => 'عملية غير معروفة. حدّث التطبيق ثم أعد المحاولة.'];
        }
        if ($done = $this->done($uuid, $user)) {
            return $done;
        }
        if (! $user->can(self::ABILITIES[$type])) {
            return ['uuid' => $uuid, 'state' => 'failed', 'message' => 'لم تعد لديك صلاحية لهذه العملية. راجع مدير النظام.'];
        }
        try {
            $id = DB::transaction(function () use ($uuid, $type, $data, $user) {
                // يُحجز الرقم أولاً، فلو وصلت العملية مرتين معاً تُقبل واحدة فقط
                $row = SyncOperation::create(['uuid' => $uuid, 'user_id' => $user->id, 'type' => $type]);
                $id = $this->{lcfirst(str_replace(' ', '', ucwords(str_replace('.', ' ', $type)))).'Op'}($data, $user);
                $row->update(['model_id' => $id]);

                return $id;
            });

            return ['uuid' => $uuid, 'state' => 'done', 'id' => $id];
        } catch (ValidationException $e) {
            return ['uuid' => $uuid, 'state' => 'failed', 'message' => array_values($e->errors())[0][0]];
        } catch (SyncFailed $e) {
            return ['uuid' => $uuid, 'state' => empty($e->extra['waiting']) ? 'failed' : 'waiting', 'message' => $e->getMessage()] + $e->extra;
        } catch (\Throwable $e) {
            if ($done = $this->done($uuid, $user)) {
                return $done;
            }
            report($e);

            return ['uuid' => $uuid, 'state' => 'failed', 'message' => 'تعذر حفظ العملية في السيرفر. أعد المحاولة، وإن تكرر ذلك فراجع مدير النظام.'];
        }
    }

    private function done(string $uuid, User $user): ?array
    {
        $row = SyncOperation::where('uuid', $uuid)->where('user_id', $user->id)->first();

        return $row ? ['uuid' => $uuid, 'state' => 'done', 'id' => (int) $row->model_id] : null;
    }

    private function check(array $data, array $rules): array
    {
        return Validator::make($data, $rules)->validate();
    }

    /** المرجع إما رقم من السيرفر، أو الرقم الفريد لعملية أنشأته بلا إنترنت. */
    private function id($ref, string $type, User $user): int
    {
        if (is_int($ref) || ctype_digit((string) $ref)) {
            return (int) $ref;
        }
        $row = SyncOperation::where('uuid', strtolower((string) $ref))->where('type', $type)->where('user_id', $user->id)->first();

        return $row ? (int) $row->model_id : throw new SyncFailed('تنتظر رفع العملية المرتبطة بها أولاً.', ['waiting' => true]);
    }

    private function studentCreateOp(array $data, User $user): int
    {
        $row = $this->check($data, self::STUDENT);
        $courses = $this->check($data, ['courses' => 'nullable|array', 'courses.*' => 'integer|exists:courses,id'])['courses'] ?? [];
        $joined = $this->check($data, ['joined_on' => 'required|date_format:Y-m-d|before_or_equal:today'])['joined_on'];
        $choice = $data['choice'] ?? null;
        $same = Student::where('name', $row['name'])->where('phone', $row['phone'])->first();
        if ($same && ! in_array($choice, ['link', 'force'], true)) {
            throw new SyncFailed('يوجد طالب مسجل بالاسم والرقم نفسيهما.', ['choices' => ['link' => 'هو الطالب نفسه، لا تكرره', 'force' => 'طالب آخر، سجّله']]);
        }
        $student = $same && $choice === 'link' ? $same : Student::create($row);
        foreach (Course::whereIn('id', $courses)->get() as $course) {
            $this->join($student->id, $course, $course->price, max($joined, $course->starts_on));
        }

        return $student->id;
    }

    private function studentUpdateOp(array $data, User $user): int
    {
        $student = Student::find($this->id($data['student'] ?? 0, 'student.create', $user)) ?? throw new SyncFailed('هذا الطالب لم يعد موجوداً.');
        $changes = array_filter(array_intersect_key($data['changes'] ?? [], self::STUDENT), 'is_array');
        $new = $this->check(array_map(fn ($c) => $c['to'] ?? null, $changes), array_intersect_key(self::STUDENT, $changes));
        if (($data['choice'] ?? null) !== 'force') {
            foreach ($changes as $field => $c) {
                $now = (string) $student->$field;
                if ($now !== (string) ($c['from'] ?? '') && $now !== (string) ($c['to'] ?? '')) {
                    throw new SyncFailed('غيّر شخص آخر بيانات الطالب «'.$student->name.'» أثناء انقطاعك. القيمة الحالية: '.($now ?: 'فارغة').'.', ['choices' => ['force' => 'اعتمد تعديلي']]);
                }
            }
        }
        $student->update($new);

        return $student->id;
    }

    private function enrollOp(array $data, User $user): int
    {
        $row = $this->check($data, ['course' => 'required|integer|exists:courses,id', 'price' => 'nullable|numeric|min:0|max:99999999', 'joined_on' => 'required|date_format:Y-m-d', 'due_on' => 'nullable|date_format:Y-m-d']);
        $student = Student::find($this->id($data['student'] ?? 0, 'student.create', $user)) ?? throw new SyncFailed('هذا الطالب لم يعد موجوداً.');
        $course = Course::findOrFail($row['course']);

        return $this->join($student->id, $course, $row['price'] ?? $course->price, $row['joined_on'], $row['due_on'] ?? null);
    }

    private function join(int $student, Course $course, $price, string $on, ?string $due = null): int
    {
        // إن سجّله جهاز آخر في الدورة نفسها فلا حاجة لتسجيل ثانٍ
        $old = Enrollment::where('student_id', $student)->where('course_id', $course->id)->first();

        return ($old ?? Enrollment::create(['student_id' => $student, 'course_id' => $course->id, 'price' => $price, 'joined_on' => $on, 'due_on' => $due]))->id;
    }

    private function paymentOp(array $data, User $user): int
    {
        $row = $this->check($data, ['course' => 'required|integer', 'amount' => 'required|numeric|min:0.001|max:99999999', 'method' => ['required', Rule::in(Lists::keys('methods'))], 'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'note' => 'nullable|string|max:200', 'payer_account' => 'nullable|string|max:150']);
        $student = $this->id($data['student'] ?? 0, 'student.create', $user);
        $enrollment = Enrollment::where('student_id', $student)->where('course_id', $row['course'])->first()
            ?? throw new SyncFailed('الطالب غير مسجل في هذه الدورة على السيرفر. تأكد من رفع تسجيله أولاً.');
        unset($row['course']);

        return $this->operations->pay($enrollment, $row, $user->id)->id;
    }

    private function sessionCreateOp(array $data, User $user): int
    {
        $row = $this->check($data, [
            'course_id' => 'required|integer|exists:courses,id', 'room_id' => 'required|integer|exists:rooms,id', 'teacher_id' => 'nullable|integer|exists:teachers,id',
            'type' => ['required', Rule::in(Lists::keys('types'))], 'date' => 'required|date_format:Y-m-d',
            'starts_at' => 'required|date_format:H:i', 'ends_at' => 'required|date_format:H:i|after:starts_at', 'note' => 'nullable|string|max:200',
        ]);
        $row['teacher_id'] = (int) (($row['teacher_id'] ?? 0) ?: Course::findOrFail($row['course_id'])->teacher_id);
        Room::where('id', $row['room_id'])->lockForUpdate()->first();
        Teacher::where('id', $row['teacher_id'])->lockForUpdate()->first();
        $args = [[$row['date']], $row['starts_at'], $row['ends_at'], (int) $row['room_id'], $row['teacher_id']];
        $clash = $this->scheduler->conflicts(...$args)->first();
        if ($clash) {
            $why = $clash->room_id == $row['room_id'] ? 'حُجزت القاعة في هذا الوقت قبل رفع حجزك' : 'لدى المدرس حصة أخرى في هذا الوقت';
            throw new SyncFailed($why.': '.$clash->course->name.'، من '.time12($clash->starts_at).' إلى '.time12($clash->ends_at).'.', [
                'suggest' => array_merge(...array_values($this->scheduler->suggest(...[...$args, (int) $row['course_id']]))),
            ]);
        }

        return ClassSession::create($row + ['status' => 'planned'])->id;
    }

    private function session(array $data, User $user): ClassSession
    {
        $session = ClassSession::find($this->id($data['session'] ?? 0, 'session.create', $user)) ?? throw new SyncFailed('هذه الحصة حُذفت من الجدول.');
        if ($user->teacher_id && ! $user->is_admin && $user->teacher_id != $session->teacher_id) {
            throw new SyncFailed('هذه الحصة ليست من حصصك.');
        }

        return $session;
    }

    private function sessionCancelOp(array $data, User $user): int
    {
        $session = $this->session($data, $user);
        if ($session->status === 'done') {
            throw new SyncFailed('سُجّل حضور هذه الحصة من جهاز آخر، فلم تُلغَ. ألغها من صفحة الحصة إن أردت.');
        }
        $session->update(['status' => 'cancelled', 'teacher_fee' => 0]);

        return $session->id;
    }

    private function attendanceOp(array $data, User $user): int
    {
        $session = $this->session($data, $user);
        if ($session->status === 'cancelled') {
            throw new SyncFailed('أُلغيت هذه الحصة، فلم يُحفظ الحضور.');
        }
        if ($session->date > date('Y-m-d')) {
            throw new SyncFailed('لا يمكن تسجيل حضور حصة لم يحن يومها.');
        }
        if ($session->status === 'done' && ($data['was'] ?? '') !== 'done' && ($data['choice'] ?? null) !== 'force') {
            throw new SyncFailed('سجّل شخص آخر حضور هذه الحصة أثناء انقطاعك.', ['choices' => ['force' => 'اعتمد الحضور الذي سجلته أنا']]);
        }
        $ids = fn ($key) => array_map(fn ($ref) => $this->id($ref, 'student.create', $user), is_array($data[$key] ?? null) ? $data[$key] : []);
        $this->operations->attendance($session, $ids('present'), $ids('roster'));

        return $session->id;
    }

    private function expenseOp(array $data, User $user): int
    {
        return Expense::create($this->check($data, [
            'title' => 'required|string|max:150', 'category' => ['required', Rule::in(Lists::keys('expenses'))],
            'amount' => 'required|numeric|min:0.001|max:99999999', 'spent_on' => 'required|date_format:Y-m-d|before_or_equal:today',
        ]) + ['user_id' => $user->id])->id;
    }

    private function payoutOp(array $data, User $user): int
    {
        return Payout::create($this->check($data, [
            'teacher_id' => 'required|integer|exists:teachers,id', 'course_id' => 'nullable|integer|exists:courses,id', 'month' => 'nullable|required_without:course_id|date_format:Y-m',
            'amount' => 'required|numeric|min:0.001|max:99999999', 'method' => ['required', Rule::in(Lists::keys('methods'))],
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'note' => 'nullable|string|max:200',
        ]) + ['user_id' => $user->id])->id;
    }
}
