@extends('layout')
@section('title', $user ? 'تعديل المستخدم' : 'مستخدم جديد')
@section('content')
@php
    $has = old('permissions', $errors->any() ? [] : ($user?->permissions ?? []));
    $presets = [
        'محاسب' => ['courses.view', 'students.view', 'payments.view', 'payments.manage', 'payouts.view', 'payouts.manage', 'expenses.manage', 'reports.view', 'reports.export', 'messages.send'],
        'استقبال' => ['schedule.view', 'schedule.manage', 'attendance.manage', 'courses.view', 'students.view', 'students.manage', 'payments.view', 'payments.manage', 'messages.send'],
        'مدرس' => ['schedule.view', 'attendance.manage'],
    ];
@endphp
<h1>{{ $user ? 'تعديل المستخدم' : 'مستخدم جديد' }}</h1>
<form method="post" action="{{ $user ? route('users.update', $user) : route('users.store') }}" class="card">@csrf @if ($user)@method('PUT')@endif
    <div class="fields">
        @include('partials.field', ['field' => 'name', 'label' => 'الاسم', 'value' => $user?->name, 'attrs' => 'required'])
        @include('partials.field', ['field' => 'email', 'label' => 'البريد الإلكتروني', 'kind' => 'email', 'value' => $user?->email, 'attrs' => 'required dir="ltr"'])
        @include('partials.field', ['field' => 'password', 'label' => $user ? 'كلمة مرور جديدة (اتركها فارغة للإبقاء)' : 'كلمة المرور', 'kind' => 'password', 'attrs' => 'autocomplete="new-password" minlength="8"'.($user ? '' : ' required')])
        @include('partials.field', ['field' => 'teacher_id', 'label' => 'حساب مدرس (يرى جدول حصصه فقط)', 'kind' => 'select', 'options' => ['' => 'لا'] + $teachers->mapWithKeys(fn ($t) => [$t->id => $t->name])->all(), 'value' => $user?->teacher_id])
    </div>
    <label class="check"><input type="checkbox" name="active" value="1" @checked($errors->any() ? old('active') : ($user?->active ?? true))> الحساب نشط</label>
    <label class="check"><input type="checkbox" name="is_admin" value="1" @checked($errors->any() ? old('is_admin') : $user?->is_admin)> مدير النظام (كل الصلاحيات وإدارة المستخدمين)</label>
    <h2>الصلاحيات</h2><div class="row"><span class="mut">تعبئة سريعة:</span>@foreach ($presets as $label => $p)<button type="button" class="btn small" data-preset="{{ implode(',', $p) }}">{{ $label }}</button>@endforeach</div>
    <div class="perms">@foreach (config('center.permissions') as $group => $items)<fieldset><legend>{{ $group }}</legend>@foreach ($items as $k => $label)<label class="check"><input type="checkbox" name="permissions[]" value="{{ $k }}" @checked(in_array($k, $has, true))> {{ $label }}</label>@endforeach</fieldset>@endforeach</div>
    <div class="row"><button class="btn main">حفظ المستخدم</button><a class="btn" href="{{ route('users') }}">رجوع</a></div>
</form>
@endsection
