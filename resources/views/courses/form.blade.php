@extends('layout')
@section('title', $course ? 'تعديل الدورة' : 'دورة جديدة')
@section('content')
@php
    $names = $teachers->mapWithKeys(fn ($t) => [$t->id => $t->name])->all() + ($course ? [$course->teacher_id => $course->teacher->name] : []);
@endphp
<h1>{{ $course ? 'تعديل الدورة' : 'دورة جديدة' }}</h1>
@if (! $names)<p class="blank">أضف مدرساً أولاً. @can('teachers.manage')<a href="{{ route('teachers') }}">إضافة مدرس</a>@endcan</p>@else
<form method="post" action="{{ $course ? route('courses.update', $course) : route('courses.store') }}" class="card">@csrf @if ($course)@method('PUT')@endif
    <div class="fields">
        @include('partials.field', ['field' => 'name', 'label' => 'اسم الدورة', 'value' => $course?->name, 'attrs' => 'required placeholder="إنجليزي محادثة"'])
        @include('partials.field', ['field' => 'teacher_id', 'label' => 'المدرس', 'kind' => 'select', 'options' => ['' => 'اختر المدرس'] + $names, 'value' => $course?->teacher_id, 'attrs' => 'required'])
        @include('partials.field', ['field' => 'starts_on', 'label' => 'تبدأ في', 'kind' => 'date', 'value' => $course?->starts_on ?? date('Y-m-d'), 'attrs' => 'required'])
        @include('partials.field', ['field' => 'ends_on', 'label' => 'تنتهي في (اختياري)', 'kind' => 'date', 'value' => $course?->ends_on])
    </div>
    <h2>ما يدفعه الطالب</h2>
    <div class="fields">
        @include('partials.field', ['field' => 'billing', 'label' => 'نظام الرسوم', 'kind' => 'select', 'options' => config('center.billing'), 'value' => $course?->billing ?? 'monthly'])
        @include('partials.field', ['field' => 'price', 'label' => 'السعر (للحصة أو الشهر أو الباقة أو الدورة)', 'kind' => 'number', 'value' => $course?->price, 'attrs' => 'required min="0"'])
        @include('partials.field', ['field' => 'package_size', 'label' => 'عدد حصص الباقة', 'kind' => 'number', 'value' => $course?->package_size ?? 8, 'attrs' => 'data-when="billing=package" min="1"'])
    </div>
    <label class="check" data-when="billing=session,package"><input type="checkbox" name="charge_absent" value="1" @checked(old('charge_absent', $course?->charge_absent))> احتساب الحصة على الطالب الغائب أيضاً</label>
    @if ($course)<p class="mut">تغيير السعر يسري على التسجيلات الجديدة فقط. لتغيير سعر طالب مسجل، عدّل تسجيله.</p>@endif
    <h2>ما يتقاضاه المدرس</h2>
    <div class="fields">
        @include('partials.field', ['field' => 'teacher_pay', 'label' => 'نظام الأجر', 'kind' => 'select', 'options' => config('center.teacher_pay'), 'value' => $course?->teacher_pay ?? 'session'])
        @include('partials.field', ['field' => 'teacher_pay_value', 'label' => 'أجر الحصة أو النسبة ٪', 'kind' => 'number', 'value' => $course?->teacher_pay_value, 'attrs' => 'data-when="teacher_pay=session,percent" min="0"'])
    </div>
    <div class="save"><button class="btn main">حفظ الدورة</button><a class="btn" href="{{ $course ? route('courses.show', $course) : route('courses') }}">رجوع</a></div>
</form>@endif
@endsection
