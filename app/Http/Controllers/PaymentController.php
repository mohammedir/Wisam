<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\Finance;
use App\Services\Lists;
use App\Services\Operations;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Finance $finance)
    {
        $month = $this->month();
        $rows = $finance->balances()->sortBy(fn ($e) => $e->student->name.$e->course->name)->values();

        return view('payments.index', [
            'month' => $month, 'rows' => $rows, 'dates' => $rows->reduce(fn ($all, $e) => $all + $e->payment_dates, []), 'debts' => $rows->filter(fn ($e) => $e->balance > 0)->sortByDesc('balance')->values(),
            'payments' => Payment::with(['student', 'course', 'user'])->whereBetween('paid_on', [$month.'-01', date('Y-m-t', strtotime($month.'-01'))])->orderByDesc('paid_on')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request, Operations $operations)
    {
        $data = $request->validate([
            'enrollment_id' => 'required|exists:enrollments,id', 'amount' => 'required|numeric|min:0.001|max:99999999',
            'method' => ['required', Rule::in(Lists::keys('methods'))], 'payer_account' => 'nullable|string|max:150', 'paid_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'note' => 'nullable|string|max:200',
        ]);
        $enrollment = Enrollment::findOrFail($data['enrollment_id']);
        unset($data['enrollment_id']);
        $payment = $operations->pay($enrollment, $data, $request->user()->id);

        return redirect()->route('payments.receipt', $payment)->with('ok', 'سُجّلت الدفعة.');
    }

    public function receipt(Payment $payment, Finance $finance)
    {
        $row = $finance->balances($payment->student_id, $payment->course_id)->first();

        return view('payments.receipt', ['payment' => $payment, 'balance' => $row?->balance ?? 0, 'when' => $row?->payment_dates[$payment->id] ?? null]);
    }

    public function void(Payment $payment)
    {
        $payment->update(['voided_at' => date('Y-m-d H:i:s')]);

        return back()->with('ok', 'أُلغيت الدفعة، وبقيت في السجل للمراجعة.');
    }
}
