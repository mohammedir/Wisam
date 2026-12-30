<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\Finance;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $archived = $request->boolean('archived');
        $counts = Enrollment::whereNull('left_on')->selectRaw('course_id, COUNT(*) as total')->groupBy('course_id')->get()->pluck('total', 'course_id');

        return view('courses.index', ['courses' => Course::with('teacher')->where('active', ! $archived)->orderBy('name')->get(), 'counts' => $counts, 'archived' => $archived]);
    }

    public function create()
    {
        return view('courses.form', ['course' => null, 'teachers' => $this->teachers()]);
    }

    public function edit(Course $course)
    {
        return view('courses.form', ['course' => $course, 'teachers' => $this->teachers()]);
    }

    public function show(Request $request, Course $course, Finance $finance)
    {
        $user = $request->user();
        $rows = $finance->balances(null, $course->id)->sortBy(fn ($e) => $e->student->name)->values();
        $in = $rows->pluck('student_id')->all();

        return view('courses.show', [
            'course' => $course, 'rows' => $rows,
            'students' => Student::where('active', true)->orderBy('name')->get()->filter(fn ($s) => ! in_array($s->id, $in))->values(),
            'sessions' => ClassSession::with(['course', 'room', 'teacher'])->visibleTo($user)->where('course_id', $course->id)->orderByDesc('date')->limit(40)->get(),
            'now' => ClassSession::with(['course', 'room', 'teacher'])->visibleTo($user)->where('course_id', $course->id)->where('date', date('Y-m-d'))->where('status', '!=', 'cancelled')->orderBy('starts_at')->get(),
            'teachers' => $user->can('payouts.view') ? $finance->teacherBalances()->filter(fn ($r) => $r->course_id === $course->id)->values() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $course = Course::create($this->validated($request));

        return redirect()->route('courses.show', $course)->with('ok', 'أُضيفت الدورة. سجّل الطلاب ثم احجز الحصص.');
    }

    public function update(Request $request, Course $course)
    {
        $course->update($this->validated($request));

        return redirect()->route('courses.show', $course)->with('ok', 'حُفظت الدورة.');
    }

    public function archive(Course $course)
    {
        // الأرشفة تنهي الدورة، فيتوقف احتساب الاشتراك الشهري
        $end = $course->ends_on && $course->ends_on < date('Y-m-d') ? $course->ends_on : date('Y-m-d');
        $course->update($course->active ? ['active' => false, 'ends_on' => $end] : ['active' => true, 'ends_on' => null]);

        return redirect()->route('courses')->with('ok', $course->active ? 'عادت الدورة نشطة.' : 'أُرشفت الدورة، وسجلها محفوظ.');
    }

    private function teachers()
    {
        return Teacher::where('active', true)->orderBy('name')->get();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:150', 'teacher_id' => 'required|exists:teachers,id',
            'billing' => 'required|in:'.implode(',', array_keys(config('center.billing'))), 'price' => 'required|numeric|min:0|max:99999999',
            'package_size' => 'nullable|required_if:billing,package|integer|min:1|max:500',
            'teacher_pay' => 'required|in:'.implode(',', array_keys(config('center.teacher_pay'))), 'teacher_pay_value' => 'nullable|numeric|min:0|max:99999999',
            'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'nullable|date_format:Y-m-d|after_or_equal:starts_on',
        ]);
        if ($data['teacher_pay'] === 'percent' && ($data['teacher_pay_value'] ?? 0) > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages(['teacher_pay_value' => 'النسبة لا تزيد على 100.']);
        }
        $data['teacher_pay_value'] = $data['teacher_pay'] === 'salary' ? 0 : ($data['teacher_pay_value'] ?? 0);

        return $data + ['charge_absent' => $request->boolean('charge_absent')];
    }
}
