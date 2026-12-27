@extends('layout')
@section('title', 'المدرسون')
@section('content')
<h1>المدرسون</h1><p class="lead-text">أضف مدرسي المركز. اضغط على اسم المدرس لتعديل بياناته.</p>
<form method="post" action="{{ route('teachers.store') }}" class="card inline">@csrf
    @include('partials.field', ['field' => 'name', 'label' => 'اسم المدرس', 'attrs' => 'required'])
    @include('partials.field', ['field' => 'phone', 'label' => 'الهاتف', 'attrs' => 'inputmode="tel" dir="ltr"'])
    @include('partials.field', ['field' => 'monthly_salary', 'label' => 'راتب شهري ثابت (إن وجد)', 'kind' => 'number'])
    <button class="btn main">إضافة مدرس</button></form>
<p class="mut">أجر الحصة أو النسبة يُحدد داخل كل دورة، لأن المدرس قد يتقاضى أجراً مختلفاً بين دورة وأخرى.</p>
@foreach ($teachers as $t)
    <details class="item"><summary><b>{{ $t->name }}</b><span dir="ltr">{{ $t->phone }}</span><span>{{ $t->monthly_salary ? 'راتب '.money($t->monthly_salary) : 'بحسب الدورة' }}</span><span>{{ $courses->get($t->id, collect())->map(fn ($c) => $c->name)->implode('، ') }}</span>@if (! $t->active)<em>متوقف</em>@endif</summary>
        <form method="post" action="{{ route('teachers.update', $t) }}" class="inline">@csrf @method('PUT')
            <label><span>الاسم</span><input name="name" value="{{ $t->name }}" required></label><label><span>الهاتف</span><input name="phone" value="{{ $t->phone }}" dir="ltr"></label><label><span>الراتب الشهري</span><input type="number" step="any" name="monthly_salary" value="{{ $t->monthly_salary }}"></label><label><span>ملاحظات</span><input name="notes" value="{{ $t->notes }}"></label>
            <label class="check"><input type="checkbox" name="active" value="1" @checked($t->active)> يعمل حالياً</label><button class="btn main">حفظ</button></form></details>
@endforeach
@endsection
