@extends('layout')
@section('title', $course->name)
@section('content')
@php $money = auth()->user()->can('payments.view'); @endphp
<div class="head"><div><h1>{{ $course->name }}</h1><p class="mut">{{ $course->teacher->name }} · {{ config('center.billing')[$course->billing] }} {{ money($course->price) }}{{ $course->billing === 'package' ? ' لكل '.$course->package_size.' حصص' : '' }} · من {{ ar_date($course->starts_on) }}{{ $course->ends_on ? ' إلى '.ar_date($course->ends_on) : '' }}</p></div>
    <div class="row">@can('schedule.manage')<a class="btn main" href="{{ route('schedule.create', ['course_id' => $course->id]) }}">حجز حصة لهذه الدورة</a>@endcan
    @can('messages.send')@can('students.view')@if ($rows->whereNull('left_on')->count())<a class="btn" href="{{ route('messages', ['course' => $course->id]) }}">مراسلة الطلاب</a>@endif @if ($course->active)<a class="btn" href="{{ route('messages', ['promo' => $course->id]) }}">إعلان عن الدورة</a>@endif @endcan @endcan
    @can('courses.manage')<a class="btn" href="{{ route('courses.edit', $course) }}">تعديل</a><form method="post" action="{{ route('courses.archive', $course) }}" data-confirm="{{ $course->active ? 'أرشفة الدورة وإنهاؤها اليوم؟' : 'إعادة الدورة نشطة؟' }}">@csrf<button class="btn">{{ $course->active ? 'أرشفة' : 'استعادة' }}</button></form>@endcan</div></div>
@if ($now->isNotEmpty())@can('attendance.manage')<h2>حصة اليوم: سجّل الحضور</h2><div class="list">@foreach ($now as $s)@include('partials.session') @endforeach</div>@endcan @endif
<h2>الطلاب ({{ $rows->whereNull('left_on')->count() }})</h2>
@can('students.manage')
<form method="post" action="{{ route('enrollments.store') }}" class="card inline">@csrf<input type="hidden" name="course_id" value="{{ $course->id }}">
    <label><span>إضافة طالب</span><select name="student_id" required data-search="اكتب اسم الطالب"><option value="">اختر الطالب</option>@foreach ($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
    <label><span>السعر</span><input type="number" step="any" name="price" value="{{ $course->price }}"></label>
    <label><span>موعد أول دفعة (اختياري)</span><input type="date" name="due_on"></label>
    <label><span>تاريخ التسجيل</span><input type="date" name="joined_on" value="{{ max(date('Y-m-d'), $course->starts_on) }}" required></label><button class="btn main">تسجيل</button></form>
@endcan
@if ($rows->isNotEmpty())
<table class="stack"><thead><tr><th>الطالب</th><th>تاريخ التسجيل</th><th>الحضور</th>@if ($money)<th>المستحق</th><th>المدفوع</th><th>المتبقي</th>@endif<th></th></tr></thead><tbody>
@foreach ($rows as $e)<tr><td>@can('students.view')<a href="{{ route('students.show', $e->student_id) }}">{{ $e->student->name }}</a>@else{{ $e->student->name }}@endcan @if ($e->left_on)<small class="mut">خرج {{ ar_date($e->left_on) }}</small>@endif</td><td>{{ ar_date($e->joined_on) }}</td><td>{{ $e->sessions_attended }} من {{ $e->sessions_total }}</td>
    @if ($money)<td>{{ money($e->due) }}</td><td>{{ money($e->paid) }}</td><td class="{{ $e->balance > 0 ? 'bad' : 'good' }}">{{ money($e->balance) }} @include('partials.late')</td>@endif
    <td>@can('payments.manage')@include('partials.pay')@endcan @can('students.manage')@include('partials.enrollment')@endcan</td></tr>@endforeach
</tbody></table>@endif
@can('payouts.view')
<h2>مستحقات المدرس عن هذه الدورة</h2>
@if ($teachers->isEmpty())<p class="mut">{{ $course->teacher_pay === 'salary' ? 'أجر هذه الدورة ضمن الراتب الشهري الثابت.' : 'لا مستحقات بعد.' }}</p>@else
<table class="stack"><thead><tr><th>المدرس</th><th>الحصص المقامة</th><th>المستحق</th><th>المدفوع</th><th>المتبقي</th></tr></thead><tbody>
@foreach ($teachers as $r)<tr><td>{{ $r->teacher->name }}</td><td>{{ $r->sessions }}</td><td>{{ money($r->earned) }}</td><td>{{ money($r->paid) }}</td><td>{{ money($r->balance) }}</td></tr>@endforeach</tbody></table>@endif
@endcan
<h2>آخر الحصص</h2>
<div class="list">@forelse ($sessions as $s)<p class="mut day">{{ ar_date($s->date, true) }}</p>@include('partials.session') @empty<p class="blank">لم تُحجز حصص لهذه الدورة.</p>@endforelse</div>
@endsection
