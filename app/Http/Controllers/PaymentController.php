<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\Finance;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Finance $finance)
    {
        $month = $this->month();
        $rows = $finance->balances()->sortBy(fn ($e) => $e->student->name.$e->course->name)->values();

        return view('payments.index', [
            'month' => $month, 'rows' => $rows, 'debts' => $rows->filter(fn ($e) => $e->balance > 0)->sortByDesc('balance')->values(),
            'payments' => Payment::with(['student', 'course', 'user'])->whereBetween('paid_on', [$month.'-01', date('Y-m-t', strtotime($month.'-01'))])->orderByDesc('paid_on')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request, Finance $finance)
    {
        $data = $request->validate([
            'enrollment_id' => 'required|exists:enrollments,id', 'amount' => 'required|numeric|min:0.001|max:99999999',
            'method' => 'required|in:cash,transfer,card', 'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'note' => 'nullable|string|max:200',
        ]);
        $enrollment = Enrollment::findOrFail($data['enrollment_id']);
        $course = Course::findOrFail($enrollment->course_id);
        unset($data['enrollment_id']);
        $payment = Payment::create($data + [
            'student_id' => $enrollment->student_id, 'course_id' => $course->id, 'teacher_id' => $course->teacher_id,
            'teacher_share' => $finance->teacherShare($course, (float) $data['amount']), 'user_id' => $request->user()->id,
        ]);

        return redirect()->route('payments.receipt', $payment)->with('ok', 'سُجّلت الدفعة.');
    }

    public function receipt(Payment $payment, Finance $finance)
    {
        return view('payments.receipt', ['payment' => $payment, 'balance' => $finance->balances($payment->student_id, $payment->course_id)->first()?->balance ?? 0]);
    }

    public function void(Payment $payment)
    {
        $payment->update(['voided_at' => date('Y-m-d H:i:s')]);

        return back()->with('ok', 'أُلغيت الدفعة، وبقيت في السجل للمراجعة.');
    }
}
