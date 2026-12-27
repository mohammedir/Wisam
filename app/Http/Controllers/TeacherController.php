<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Teacher;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    public function index()
    {
        return view('teachers', ['teachers' => Teacher::orderByDesc('active')->orderBy('name')->get(), 'courses' => Course::where('active', true)->orderBy('name')->get()->groupBy('teacher_id')]);
    }

    public function store(Request $request)
    {
        Teacher::create($this->validated($request));

        return back()->with('ok', 'أُضيف المدرس.');
    }

    public function update(Request $request, Teacher $teacher)
    {
        $teacher->update($this->validated($request) + ['active' => $request->boolean('active')]);

        return back()->with('ok', 'حُفظت بيانات المدرس.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'phone' => 'nullable|string|max:40',
            'monthly_salary' => 'nullable|numeric|min:0|max:99999999', 'notes' => 'nullable|string|max:2000',
        ]);
        $data['monthly_salary'] ??= 0;

        return $data;
    }
}
