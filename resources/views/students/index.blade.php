@extends('layout')
@section('title', 'الطلاب')
@section('content')
@php
    $v = fn ($k) => $f[$k] ?? '';
    $advanced = array_diff_key($f, ['q' => 1]);
    $groups = ['الأساسية' => ['name', 'phone', 'gender', 'birth_date', 'age', 'address'], 'ولي الأمر والدراسة' => ['guardian', 'guardian_phone', 'guardian_job', 'grade', 'courses', 'attendance'], 'الرسوم' => ['due', 'paid', 'balance', 'late_days'], 'أخرى' => ['created_at', 'active', 'notes']];
    $write = auth()->user()->can('messages.send');
    $pick = $write || auth()->user()->can('students.export');
    $usual = ['name', 'phone', 'birth_date', 'address', 'guardian', 'courses'];
@endphp
<div class="head"><h1>الطلاب</h1><div class="row">@if ($write && $total)<a class="btn" href="{{ route('messages', $f) }}">{!! icon('messages') !!}{{ $f ? 'مراسلة هؤلاء' : 'مراسلة الطلاب' }}</a>@endif @can('students.export')<button type="button" class="btn" data-open="export">{!! icon('download') !!}تصدير إلى Excel</button>@endcan @can('students.manage')<a class="btn main" href="{{ route('students.create') }}">{!! icon('add') !!}طالب جديد</a>@endcan</div></div>
<form class="search" action="{{ route('students') }}">
    <div class="find inline"><input type="search" name="q" value="{{ $v('q') }}" placeholder="ابحث بالاسم أو الرقم أو ولي الأمر" aria-label="بحث"><button class="btn main">بحث</button></div>
    <details class="more" @if ($advanced) open @endif><summary>بحث متقدم: الميلاد، السكن، الدورة وغيرها</summary>
        <h3>تاريخ الميلاد</h3><p class="mut">املأ ما تحتاجه فقط. مثال: من سنة 2000 إلى سنة 2005، ومعها شهر مايو.</p>
        <div class="fields">
            <label><span>من سنة</span><input type="number" name="year_from" value="{{ $v('year_from') }}" placeholder="2000" min="1900" max="2100" inputmode="numeric"></label>
            <label><span>إلى سنة</span><input type="number" name="year_to" value="{{ $v('year_to') }}" placeholder="2005" min="1900" max="2100" inputmode="numeric"></label>
            <label><span>شهر الميلاد</span><select name="month"><option value="">كل الأشهر</option>@foreach (\App\Services\StudentFilter::MONTHS as $n => $name)<option value="{{ $n }}" @selected($v('month') === $n)>{{ $n }} - {{ $name }}</option>@endforeach</select></label>
            <label><span>يوم الميلاد</span><select name="day"><option value="">كل الأيام</option>@for ($n = 1; $n <= 31; $n++)<option value="{{ $n }}" @selected($v('day') === $n)>{{ $n }}</option>@endfor</select></label>
        </div>
        <h3>بيانات أخرى</h3>
        <div class="fields">
            <div class="pair"><label><span>العمر من</span><input type="number" name="age_from" value="{{ $v('age_from') }}" min="1" max="99" inputmode="numeric"></label><label><span>إلى</span><input type="number" name="age_to" value="{{ $v('age_to') }}" min="1" max="99" inputmode="numeric"></label></div>
            <label><span>الدورة</span><select name="course"><option value="">كل الدورات</option>@foreach ($courses as $c)<option value="{{ $c->id }}" @selected($v('course') === $c->id)>{{ $c->name }}</option>@endforeach</select></label>
            <label><span>الجنس</span><select name="gender"><option value="">الكل</option>@foreach (config('center.genders') as $k => $name)<option value="{{ $k }}" @selected($v('gender') === $k)>{{ $name }}</option>@endforeach</select></label>
            <label><span>مكان السكن</span><input name="address" value="{{ $v('address') }}"></label>
            <label><span>مهنة ولي الأمر</span><input name="job" value="{{ $v('job') }}"></label>
            <label><span>الصف</span><input name="grade" value="{{ $v('grade') }}"></label>
            <label><span>سُجّل في المركز من</span><input type="date" name="since" value="{{ $v('since') }}"></label>
            <label><span>سُجّل في المركز حتى</span><input type="date" name="until" value="{{ $v('until') }}"></label>
            <label><span>حالة الطالب</span><select name="status"><option value="">النشطون</option><option value="archived" @selected($v('status') === 'archived')>المؤرشفون</option><option value="all" @selected($v('status') === 'all')>الجميع</option></select></label>
            <label><span>ترتيب حسب</span><select name="sort">@foreach (\App\Services\StudentFilter::SORTS as $k => $name)<option value="{{ $k }}" @selected($v('sort') === $k)>{{ $name }}</option>@endforeach</select></label>
        </div>
        @can('payments.view')<label class="check"><input type="checkbox" name="owing" value="1" @checked($v('owing'))> الطلاب الذين عليهم رسوم فقط</label>@endcan
        <div class="save"><button class="btn main">عرض النتائج</button></div></details>
</form>
<div class="result"><b>{{ $total }} طالب</b>@foreach ($tags as $tag)<em>{{ $tag }}</em>@endforeach @if ($f)<a href="{{ route('students') }}">مسح البحث</a>@endif</div>
@if ($students->isEmpty())<p class="blank">{{ $f ? 'لا يوجد طالب بهذه المواصفات. جرّب تخفيف شروط البحث.' : 'لا يوجد طلاب بعد.' }}</p>@else
<table class="stack"><thead><tr>@if ($pick)<th><label class="check"><input type="checkbox" id="pick-all" aria-label="تحديد كل الطلاب في هذه الصفحة"></label></th>@endif<th>الطالب</th><th>رقم التواصل</th><th>تاريخ الميلاد</th><th>السكن</th><th>الدورات</th></tr></thead><tbody>
@foreach ($students as $s)<tr>@if ($pick)<td><label class="check"><input type="checkbox" class="pick" value="{{ $s->id }}" aria-label="تحديد {{ $s->name }}"><span class="only-small">تحديد</span></label></td>@endif<td><a href="{{ route('students.show', $s) }}"><b>{{ $s->name }}</b></a>@if (! $s->active) <em>مؤرشف</em>@endif</td><td><a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $s->phone) }}" dir="ltr">{{ $s->phone }}</a></td><td>{{ $s->birth_date ? ar_date($s->birth_date) : '' }}@if ($s->birth_date) <small class="mut">{{ age($s->birth_date) }} سنة</small>@endif</td><td>{{ $s->address }}</td><td>{{ $s->enrollments->filter(fn ($e) => ! $e->left_on)->map(fn ($e) => $e->course->name)->implode('، ') }}</td></tr>@endforeach
</tbody></table>
<div class="row">@if ($students->previousPageUrl())<a class="btn" href="{{ $students->previousPageUrl() }}">السابق</a>@endif @if ($students->nextPageUrl())<a class="btn" href="{{ $students->nextPageUrl() }}">التالي</a>@endif</div>@endif
@if ($pick)<div class="picked" hidden><b></b>@if ($write)<a class="btn main small" href="{{ route('messages', ['status' => 'all', 'picked' => 1]) }}">مراسلة المحددين</a>@endif @can('students.export')<button type="button" class="btn small" data-open="export" data-selected>تصدير المحددين</button>@endcan<button type="button" class="btn small" id="pick-none">إلغاء التحديد</button></div>@endif
@can('students.export')
<dialog id="export" class="sheet" aria-labelledby="export-title"><form method="post" action="{{ route('students.export') }}" data-download>@csrf
    @foreach ($f as $k => $value)<input type="hidden" name="{{ $k }}" value="{{ $value }}">@endforeach
    <input type="hidden" name="ids">
    <h2 id="export-title">تصدير بيانات الطلاب</h2>
    <fieldset class="choice"><legend>أي طلاب؟</legend><label><input type="radio" name="scope" value="all" checked><span>{{ $f ? 'كل نتائج البحث' : 'كل الطلاب' }} ({{ $total }})</span></label><label><input type="radio" name="scope" value="selected"><span><bdi>المحددون فقط (<output>0</output>)</bdi></span></label></fieldset>
    <div class="row"><b>أي معلومات؟</b><button type="button" class="btn small" data-all="1">تحديد الكل</button><button type="button" class="btn small" data-all="0">إلغاء الكل</button></div>
    <div class="perms">@foreach ($groups as $group => $keys)
        @php $shown = array_intersect_key($columns, array_flip($keys)); @endphp
        @if ($shown)<fieldset><legend>{{ $group }}</legend>@foreach ($shown as $k => $c)<label class="check"><input type="checkbox" name="columns[]" value="{{ $k }}" @checked(in_array($k, $usual, true))> {{ $c[0] }}</label>@endforeach</fieldset>@endif
    @endforeach</div>
    <p class="err" role="alert"></p>
    <div class="save"><button class="btn main">تنزيل ملف Excel</button><button type="button" class="btn" data-close>إغلاق</button></div>
</form></dialog>
@endcan
@endsection
