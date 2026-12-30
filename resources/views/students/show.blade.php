@extends('layout')
@section('title', $student->name)
@section('content')
@php $money = auth()->user()->can('payments.view'); @endphp
<div class="head"><div><h1>{{ $student->name }}</h1>@if ($student->phone)<p class="phone"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $student->phone) }}" dir="ltr">{{ $student->phone }}</a></p>@endif</div>
    <div class="row">@can('messages.send')<a class="btn" href="{{ route('messages', ['student' => $student->id]) }}">{!! icon('messages') !!}إرسال رسالة</a>@endcan @can('students.manage')<a class="btn" href="{{ route('students.edit', $student) }}">تعديل</a><form method="post" action="{{ route('students.archive', $student) }}" data-confirm="{{ $student->active ? 'أرشفة الطالب وإنهاء تسجيله في كل الدورات اليوم؟' : 'إعادة الطالب نشطاً؟' }}">@csrf<button class="btn">{{ $student->active ? 'أرشفة' : 'استعادة' }}</button></form>@endcan</div></div>
@php
    $facts = array_filter([
        'الجنس' => config('center.genders')[$student->gender] ?? null,
        'تاريخ الميلاد' => $student->birth_date ? ar_date($student->birth_date).' ('.age($student->birth_date).' سنة)' : null,
        'مكان السكن' => $student->address, 'ولي الأمر' => $student->guardian, 'رقم ولي الأمر' => $student->guardian_phone, 'مهنة ولي الأمر' => $student->guardian_job,
        'الصف' => $student->grade, 'ملاحظات' => $student->notes,
    ]);
@endphp
@if ($facts)<dl class="facts">@foreach ($facts as $name => $text)<div><dt>{{ $name }}</dt><dd>@if ($name === 'رقم ولي الأمر')<a href="tel:{{ preg_replace('/[^0-9+]/', '', $text) }}" dir="ltr">{{ $text }}</a>@else{{ $text }}@endif</dd></div>@endforeach</dl>@endif
@if ($money)<div class="figs"><div><span>إجمالي المستحق</span><b>{{ money($rows->sum('due')) }}</b></div><div><span>المدفوع</span><b>{{ money($rows->sum('paid')) }}</b></div><div><span>المتبقي</span><b class="{{ $rows->sum('balance') > 0 ? 'bad' : '' }}">{{ money($rows->sum('balance')) }}</b></div></div>@endif
<h2>دورات الطالب</h2>
@if ($rows->isEmpty())<p class="blank">الطالب غير مسجل في أي دورة.</p>@else
<table class="stack"><thead><tr><th>الدورة</th><th>تاريخ التسجيل</th><th>الحضور</th>@if ($money)<th>المستحق</th><th>المدفوع</th><th>المتبقي</th>@endif<th></th></tr></thead><tbody>
@foreach ($rows as $e)<tr><td>@can('courses.view')<a href="{{ route('courses.show', $e->course_id) }}">{{ $e->course->name }}</a>@else{{ $e->course->name }}@endcan <small class="mut">{{ config('center.billing')[$e->course->billing] }}{{ $e->left_on ? '، خرج '.ar_date($e->left_on) : '' }}</small></td><td>{{ ar_date($e->joined_on) }}</td><td>{{ $e->sessions_attended }} من {{ $e->sessions_total }}</td>
    @if ($money)<td>{{ money($e->due) }}@if ($e->adjustment)<small class="mut"> تعديل {{ money($e->adjustment) }} {{ $e->adjustment_note }}</small>@endif</td><td>{{ money($e->paid) }}</td><td class="{{ $e->balance > 0 ? 'bad' : 'good' }}">{{ money($e->balance) }} @include('partials.late')</td>@endif
    <td>@can('payments.manage')@include('partials.pay')@endcan @can('students.manage')@include('partials.enrollment')@endcan</td></tr>@endforeach</tbody></table>@endif
@can('students.manage')@if ($student->active && $courses->isNotEmpty())
<form method="post" action="{{ route('enrollments.store') }}" class="card inline">@csrf<input type="hidden" name="student_id" value="{{ $student->id }}">
    <label><span>تسجيل في دورة</span><select name="course_id" required data-search="اكتب اسم الدورة"><option value="">اختر الدورة</option>@foreach ($courses as $c)<option value="{{ $c->id }}">{{ $c->name }} – {{ money($c->price) }}</option>@endforeach</select></label>
    <label><span>سعر خاص (اختياري)</span><input type="number" step="any" name="price"></label><label><span>تاريخ التسجيل</span><input type="date" name="joined_on" value="{{ date('Y-m-d') }}" required></label><label><span>موعد أول دفعة (اختياري)</span><input type="date" name="due_on"></label><button class="btn main">تسجيل</button></form>
@endif @endcan
@if ($money)<h2>المدفوعات</h2>@include('partials.payments', ['hide' => true])@endif
@endsection
