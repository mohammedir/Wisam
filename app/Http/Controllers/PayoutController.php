<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use App\Models\Teacher;
use App\Services\Finance;
use App\Services\Lists;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayoutController extends Controller
{
    public function index(Finance $finance)
    {
        $month = $this->month();
        $paid = Payout::valid()->whereNull('course_id')->where('month', $month)->get()->groupBy('teacher_id')->map(fn ($g) => $g->sum('amount'));

        return view('payouts', [
            'month' => $month, 'rows' => $finance->teacherBalances(), 'paid' => $paid,
            'salaried' => Teacher::where('monthly_salary', '>', 0)->where('active', true)->orderBy('name')->get(),
            'payouts' => Payout::with(['teacher', 'course', 'user'])->whereBetween('paid_on', [$month.'-01', date('Y-m-t', strtotime($month.'-01'))])->orderByDesc('paid_on')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        // دفعة عن دورة محددة، أو راتب ثابت عن شهر محدد
        $data = $request->validate([
            'teacher_id' => 'required|exists:teachers,id', 'course_id' => 'nullable|exists:courses,id', 'month' => 'nullable|required_without:course_id|date_format:Y-m',
            'amount' => 'required|numeric|min:0.001|max:99999999', 'method' => ['required', Rule::in(Lists::keys('methods'))],
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'note' => 'nullable|string|max:200',
        ]);
        Payout::create($data + ['user_id' => $request->user()->id]);

        return back()->with('ok', 'سُجّل الصرف.');
    }

    public function void(Payout $payout)
    {
        $payout->update(['voided_at' => date('Y-m-d H:i:s')]);

        return back()->with('ok', 'أُلغي الصرف، وبقي في السجل للمراجعة.');
    }
}
