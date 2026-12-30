<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\Expense;
use App\Models\ListItem;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Student;
use App\Services\Lists;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ListController extends Controller
{
    public function index()
    {
        $used = [];
        foreach (array_keys(Lists::LISTS) as $list) {
            foreach (Lists::items($list) as $item) {
                $used[$item->id] = $this->used($item);
            }
        }

        return view('lists', ['used' => $used]);
    }

    public function store(Request $request, string $list)
    {
        abort_if(! isset(Lists::LISTS[$list]), 404);
        $name = $this->name($request, $list);
        ListItem::create([
            'list' => $list, 'key' => $this->byName($list) ? $name : 'x'.strtolower(Str::random(9)), 'name' => $name,
            'needs_account' => $list === 'methods' && $request->boolean('needs_account'), 'active' => true,
        ]);

        return redirect()->to(route('lists').'#'.$list)->with('ok', 'أُضيف «'.$name.'» إلى '.Lists::LISTS[$list][0].'.');
    }

    public function update(Request $request, ListItem $item)
    {
        $name = $this->name($request, $item->list, $item);
        $active = $request->boolean('active');
        if (! $active) {
            $this->keepOne($item);
        }
        DB::transaction(function () use ($item, $name, $active, $request) {
            $old = $item->key;
            $item->update(['name' => $name, 'key' => $this->byName($item->list) ? $name : $old, 'active' => $active, 'needs_account' => $item->list === 'methods' && $request->boolean('needs_account')]);
            // هذه القوائم يُحفظ اسمها داخل السجلات، فيتغير فيها أيضاً
            if ($item->key !== $old) {
                match ($item->list) {
                    'expenses' => Expense::where('category', $old)->update(['category' => $name]),
                    'grades' => Student::where('grade', $old)->update(['grade' => $name]),
                    'areas' => Student::where('address', $old)->update(['address' => $name]),
                };
            }
        });

        return redirect()->to(route('lists').'#'.$item->list)->with('ok', 'حُفظ «'.$name.'».');
    }

    public function destroy(ListItem $item)
    {
        if (! in_array($item->list, ['grades', 'areas'], true) && $this->used($item)) {
            return redirect()->to(route('lists').'#'.$item->list)->withErrors(['name' => '«'.$item->name.'» مستخدم في سجلات سابقة. أوقفه بدلاً من حذفه.']);
        }
        if ($item->active) {
            $this->keepOne($item);
        }
        $item->delete();

        return redirect()->to(route('lists').'#'.$item->list)->with('ok', 'حُذف «'.$item->name.'».');
    }

    private function byName(string $list): bool
    {
        return in_array($list, ['expenses', 'grades', 'areas'], true);
    }

    private function name(Request $request, string $list, ?ListItem $item = null): string
    {
        $name = $request->validate(['name' => 'required|string|max:60'])['name'];
        foreach (Lists::items($list) as $other) {
            if ($other->id !== $item?->id && $other->name === $name) {
                throw ValidationException::withMessages(['name' => '«'.$name.'» موجود في القائمة'.($other->active ? '.' : '، لكنه موقوف. فعّله من جديد.')]);
            }
        }

        return $name;
    }

    /** لا يبقى نموذج الدفع أو الحجز أو المصروف بلا خيار واحد. */
    private function keepOne(ListItem $item): void
    {
        $left = array_diff(Lists::keys($item->list), [$item->key]);
        if (! $left && ! in_array($item->list, ['grades', 'areas'], true)) {
            throw ValidationException::withMessages(['name' => 'يجب أن يبقى بند واحد على الأقل في هذه القائمة.']);
        }
    }

    private function used(ListItem $item): int
    {
        return match ($item->list) {
            'expenses' => Expense::where('category', $item->key)->count(),
            'methods' => Payment::where('method', $item->key)->count() + Payout::where('method', $item->key)->count(),
            'types' => ClassSession::where('type', $item->key)->count(),
            'grades' => Student::where('grade', $item->key)->count(),
            'areas' => Student::where('address', $item->key)->count(),
        };
    }
}
