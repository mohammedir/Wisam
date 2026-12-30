@extends('layout')
@section('title', $student ? 'تعديل الطالب' : 'طالب جديد')
@section('content')
@php
    $extra = ['gender', 'guardian_phone', 'birth_date', 'address', 'guardian', 'guardian_job', 'grade', 'notes'];
    $open = $student || array_filter($extra, fn ($k) => old($k) || $errors->has($k));
@endphp
<h1>{{ $student ? 'تعديل بيانات الطالب' : 'تسجيل طالب جديد' }}</h1>
<p class="lead-text">اكتب الاسم ورقم التواصل فقط، ثم اضغط حفظ. بقية البيانات يمكنك إضافتها لاحقاً.</p>
<form method="post" action="{{ $student ? route('students.update', $student) : route('students.store') }}" class="card">@csrf @if ($student)@method('PUT')@endif
    <div class="fields">
        @include('partials.field', ['field' => 'name', 'label' => 'اسم الطالب', 'value' => $student?->name, 'attrs' => 'required autocomplete="off"'])
        @include('partials.field', ['field' => 'phone', 'label' => 'رقم التواصل', 'value' => $student?->phone, 'kind' => 'tel', 'attrs' => 'required inputmode="tel" dir="ltr" autocomplete="off"'])
    </div>
    <details class="more" @if ($open) open @endif><summary>بيانات إضافية (اختيارية)</summary>
        <div class="fields">
            @include('partials.field', ['field' => 'gender', 'label' => 'الجنس', 'kind' => 'select', 'options' => ['' => 'غير محدد'] + config('center.genders'), 'value' => $student?->gender])
            @include('partials.field', ['field' => 'birth_date', 'label' => 'تاريخ الميلاد', 'kind' => 'date', 'value' => $student?->birth_date, 'attrs' => 'max="'.date('Y-m-d').'"'])
            @include('partials.field', ['field' => 'address', 'label' => 'مكان السكن', 'value' => $student?->address, 'attrs' => 'list="areas"'])
            @include('partials.field', ['field' => 'guardian', 'label' => 'اسم ولي الأمر', 'value' => $student?->guardian])
            @include('partials.field', ['field' => 'guardian_phone', 'label' => 'رقم التواصل مع ولي الأمر', 'value' => $student?->guardian_phone, 'kind' => 'tel', 'attrs' => 'inputmode="tel" dir="ltr" autocomplete="off"'])
            @include('partials.field', ['field' => 'guardian_job', 'label' => 'مهنة ولي الأمر', 'value' => $student?->guardian_job])
            @include('partials.field', ['field' => 'grade', 'label' => 'الصف الدراسي', 'value' => $student?->grade, 'attrs' => 'list="grades"'])
            @include('partials.field', ['field' => 'notes', 'label' => 'ملاحظات', 'kind' => 'textarea', 'value' => $student?->notes, 'css' => 'wide'])
        </div></details>
    @foreach (['areas', 'grades'] as $list)<datalist id="{{ $list }}">@foreach (\App\Services\Lists::keys($list) as $name)<option value="{{ $name }}"></option>@endforeach</datalist>@endforeach
    @if (! $student && $courses->isNotEmpty())<fieldset><legend>في أي دورة يسجّل؟ (اختياري)</legend><div class="ticks">@foreach ($courses as $c)<label class="check"><input type="checkbox" name="courses[]" value="{{ $c->id }}" @checked(in_array((string) $c->id, old('courses', []), true))> <span><b>{{ $c->name }}</b> <small class="mut">{{ money($c->price) }} {{ config('center.billing')[$c->billing] }}</small></span></label>@endforeach</div></fieldset>@endif
    <div class="save"><button class="btn main">{{ $student ? 'حفظ التعديل' : 'حفظ الطالب' }}</button><a class="btn" href="{{ $student ? route('students.show', $student) : route('students') }}">رجوع</a></div>
</form>
@endsection
