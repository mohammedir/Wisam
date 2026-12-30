<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\Lists;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index()
    {
        $month = $this->month();

        return view('expenses', ['month' => $month, 'expenses' => Expense::whereBetween('spent_on', [$month.'-01', date('Y-m-t', strtotime($month.'-01'))])->orderByDesc('spent_on')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150', 'category' => ['required', Rule::in(Lists::keys('expenses'))],
            'amount' => 'required|numeric|min:0.001|max:99999999', 'spent_on' => 'required|date_format:Y-m-d|before_or_equal:today',
        ]);
        Expense::create($data + ['user_id' => $request->user()->id]);

        return back()->with('ok', 'سُجّل المصروف.');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return back()->with('ok', 'حُذف المصروف.');
    }
}
