<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** للمدير فقط، حتى لا يمنح مستخدم نفسه صلاحيات إضافية. */
class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::with('teacher')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('users.form', ['user' => null, 'teachers' => Teacher::orderBy('name')->get()]);
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user, 'teachers' => Teacher::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        User::create($this->validated($request, null));

        return redirect()->route('users')->with('ok', 'أُضيف المستخدم.');
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if ($user->id === $request->user()->id && (! $data['is_admin'] || ! $data['active'])) {
            throw ValidationException::withMessages(['is_admin' => 'لا يمكنك إيقاف حسابك أو إزالة صفة المدير عنه.']);
        }
        $password = $data['password'] ?? null;
        unset($data['password']);
        $user->update($data);
        if ($password) {
            $user->changePassword($password);
            if ($user->id === $request->user()->id) {
                $request->session()->put('device', $user->deviceKey());
            }
        }

        return redirect()->route('users')->with('ok', 'حُفظ المستخدم.');
    }

    private function validated(Request $request, ?User $user): array
    {
        $all = array_merge(...array_map('array_keys', array_values(config('center.permissions'))));
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user?->id)],
            'password' => ($user ? 'nullable' : 'required').'|string|min:8', 'teacher_id' => 'nullable|exists:teachers,id',
            'permissions' => 'nullable|array', 'permissions.*' => Rule::in($all),
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        // من يضيف أو يعدّل يحتاج إلى رؤية الصفحة أيضاً
        $chosen = $data['permissions'] ?? [];
        foreach ($chosen as $permission) {
            $view = str_replace('.manage', '.view', $permission);
            if (in_array($view, $all, true) && ! in_array($view, $chosen, true)) {
                $chosen[] = $view;
            }
        }

        return ['permissions' => array_values($chosen), 'is_admin' => $request->boolean('is_admin'), 'active' => $request->boolean('active'), 'teacher_id' => $data['teacher_id'] ?? null] + $data;
    }
}
