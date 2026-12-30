<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Student;
use App\Services\Finance;
use App\Services\StudentFilter;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    /** البيانات التي يمكن تصديرها: العنوان والنوع. المبالغ تحتاج صلاحية عرض المدفوعات. */
    private const COLUMNS = [
        'name' => ['اسم الطالب', 'text'], 'phone' => ['رقم التواصل', 'text'], 'birth_date' => ['تاريخ الميلاد', 'date'], 'age' => ['العمر', 'int'], 'gender' => ['الجنس', 'text'], 'address' => ['مكان السكن', 'text'],
        'guardian' => ['ولي الأمر', 'text'], 'guardian_phone' => ['رقم ولي الأمر', 'text'], 'guardian_job' => ['مهنة ولي الأمر', 'text'], 'grade' => ['الصف', 'text'], 'courses' => ['الدورات', 'text'], 'created_at' => ['تاريخ التسجيل', 'date'],
        'attendance' => ['الحضور', 'text'], 'due' => ['المستحق', 'money', true], 'paid' => ['المدفوع', 'money', true], 'balance' => ['المتبقي', 'money', true], 'late_days' => ['أيام التأخير', 'int'], 'active' => ['الحالة', 'text'], 'notes' => ['ملاحظات', 'text'],
    ];

    public function index(Request $request, StudentFilter $filter)
    {
        $f = $filter->read($request, $request->user());

        return view('students.index', [
            'f' => $f, 'tags' => $filter->describe($f), 'total' => $filter->query($f)->count(), 'students' => $filter->query($f)->simplePaginate(50)->withQueryString(),
            'courses' => Course::orderBy('name')->get(), 'columns' => $this->columns($request),
        ]);
    }

    public function export(Request $request, StudentFilter $filter, Finance $finance)
    {
        $columns = array_intersect_key($this->columns($request), array_flip(array_filter((array) $request->input('columns', []), 'is_string')));
        if (! $columns) {
            return back()->withErrors(['columns' => 'اختر معلومة واحدة على الأقل للتصدير.']);
        }
        $f = $filter->read($request, $request->user());
        if ($request->input('scope') === 'selected') {
            $ids = array_values(array_filter(array_map('intval', explode(',', (string) $request->input('ids')))));
            if (! $ids) {
                return back()->withErrors(['ids' => 'لم تحدد أي طالب. ضع علامة بجانب الأسماء أولاً، أو اختر تصدير كل النتائج.']);
            }
            $students = $filter->sort(Student::with('enrollments.course')->whereIn('id', $ids), $f)->get();
            $note = 'طلاب محددون';
        } else {
            $students = $filter->query($f)->get();
            $note = implode('، ', $filter->describe($f)) ?: 'كل الطلاب النشطين';
        }
        $rows = array_intersect_key($columns, array_flip(['attendance', 'due', 'paid', 'balance', 'late_days'])) ? $finance->balances()->groupBy('student_id') : collect();
        $sign = config('center.currencies')[Setting::get('currency', 'SAR')][1];
        $data = $students->map(function ($s) use ($columns, $rows) {
            $mine = $rows->get($s->id) ?? collect();
            $values = [
                'age' => age($s->birth_date), 'courses' => $s->enrollments->filter(fn ($e) => ! $e->left_on)->map(fn ($e) => $e->course->name)->implode('، '), 'active' => $s->active ? 'نشط' : 'مؤرشف',
                'attendance' => $mine->isEmpty() ? '' : $mine->sum('sessions_attended').' من '.$mine->sum('sessions_total'), 'due' => $mine->sum('due'), 'paid' => $mine->sum('paid'), 'balance' => $mine->sum('balance'), 'late_days' => $mine->max('late_days') ?: null, 'gender' => config('center.genders')[$s->gender] ?? null,
                'created_at' => $s->created_at ? substr((string) $s->created_at, 0, 10) : null,
            ];

            return array_map(fn ($k) => array_key_exists($k, $values) ? $values[$k] : $s->$k, array_keys($columns));
        })->values()->all();
        $heads = array_map(fn ($c) => [$c[0].($c[1] === 'money' ? " ($sign)" : ''), $c[1], $c[2] ?? false], array_values($columns));
        // عمود الترقيم أولاً
        array_unshift($heads, ['م', 'int']);
        $data = array_map(fn ($row, $i) => [$i + 1, ...$row], $data, array_keys($data));

        return $this->excel([['name' => 'الطلاب', 'title' => 'بيانات الطلاب', 'note' => $note.' · العدد '.count($data), 'blocks' => [['columns' => $heads, 'rows' => $data]]]], 'بيانات الطلاب '.date('Y-m-d'));
    }

    private function columns(Request $request): array
    {
        return $request->user()->can('payments.view') ? self::COLUMNS : array_diff_key(self::COLUMNS, array_flip(['due', 'paid', 'balance', 'late_days']));
    }

    public function create()
    {
        return view('students.form', ['student' => null, 'courses' => Course::where('active', true)->orderBy('name')->get()]);
    }

    public function edit(Student $student)
    {
        return view('students.form', ['student' => $student, 'courses' => collect()]);
    }

    public function show(Student $student, Finance $finance)
    {
        $rows = $finance->balances($student->id);
        $in = $rows->pluck('course_id')->all();

        return view('students.show', [
            'student' => $student, 'rows' => $rows, 'dates' => $rows->reduce(fn ($all, $e) => $all + $e->payment_dates, []),
            'courses' => Course::where('active', true)->orderBy('name')->get()->filter(fn ($c) => ! in_array($c->id, $in))->values(),
            'payments' => Payment::with('course')->where('student_id', $student->id)->orderByDesc('paid_on')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $request->validate(['courses' => 'nullable|array', 'courses.*' => 'exists:courses,id']);
        $student = Student::create($data);
        foreach (Course::whereIn('id', $request->input('courses', []))->get() as $course) {
            Enrollment::create(['course_id' => $course->id, 'student_id' => $student->id, 'price' => $course->price, 'joined_on' => max(date('Y-m-d'), $course->starts_on)]);
        }

        return redirect()->route('students.show', $student)->with('ok', 'تم تسجيل الطالب بنجاح.');
    }

    public function update(Request $request, Student $student)
    {
        $student->update($this->validated($request));

        return redirect()->route('students.show', $student)->with('ok', 'حُفظت بيانات الطالب.');
    }

    public function archive(Student $student)
    {
        if ($student->active) {
            Enrollment::where('student_id', $student->id)->whereNull('left_on')->update(['left_on' => date('Y-m-d')]);
        }
        $student->update(['active' => ! $student->active]);

        return redirect()->route('students.show', $student)->with('ok', $student->active ? 'عاد الطالب نشطاً. أعد فتح تسجيله في الدورات المطلوبة.' : 'أُرشف الطالب وانتهى تسجيله في الدورات، ورصيده محفوظ.');
    }

    public function enroll(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:students,id', 'course_id' => 'required|exists:courses,id',
            'price' => 'nullable|numeric|min:0|max:99999999', 'joined_on' => 'required|date_format:Y-m-d', 'due_on' => 'nullable|date_format:Y-m-d',
        ]);
        if (Enrollment::where('student_id', $data['student_id'])->where('course_id', $data['course_id'])->exists()) {
            return back()->withErrors(['student_id' => 'الطالب مسجل في هذه الدورة من قبل.']);
        }
        $data['price'] ??= Course::findOrFail($data['course_id'])->price;
        Enrollment::create($data);

        return back()->with('ok', 'سُجّل الطالب في الدورة.');
    }

    public function updateEnrollment(Request $request, Enrollment $enrollment)
    {
        $data = $request->validate([
            'price' => 'required|numeric|min:0|max:99999999', 'adjustment' => 'nullable|numeric|between:-99999999,99999999', 'adjustment_note' => 'nullable|string|max:200',
            'joined_on' => 'required|date_format:Y-m-d', 'left_on' => 'nullable|date_format:Y-m-d|after_or_equal:joined_on', 'due_on' => 'nullable|date_format:Y-m-d',
        ]);
        $data['adjustment'] ??= 0;
        $enrollment->update($data);

        return back()->with('ok', 'حُفظ التسجيل.');
    }

    public function deleteEnrollment(Enrollment $enrollment)
    {
        $match = fn ($q) => $q->where('student_id', $enrollment->student_id)->where('course_id', $enrollment->course_id);
        if ($match(Payment::query())->exists() || $match(Attendance::query())->exists()) {
            return back()->withErrors(['student_id' => 'لهذا التسجيل حضور أو مدفوعات. حدد تاريخ خروج بدلاً من حذفه.']);
        }
        $enrollment->delete();

        return back()->with('ok', 'حُذف التسجيل.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:150', 'phone' => 'required|string|max:40', // الاسم ورقم التواصل فقط إجباريان
            'birth_date' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'address' => 'nullable|string|max:200',
            'guardian' => 'nullable|string|max:150', 'guardian_job' => 'nullable|string|max:200', 'guardian_phone' => 'nullable|string|max:40', 'gender' => 'nullable|in:male,female', 'grade' => 'nullable|string|max:80', 'notes' => 'nullable|string|max:2000',
        ]);
    }
}
