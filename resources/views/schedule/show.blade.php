@extends('layout')
@section('title', 'الحصة')
@section('content')
<div class="head"><div><h1>{{ $session->course->name }}</h1><p class="mut">{{ ar_date($session->date, true) }}، من {{ time12($session->starts_at) }} إلى {{ time12($session->ends_at) }} · {{ $session->room->name }} · {{ $session->teacher->name }} · {{ \App\Services\Lists::name('types', $session->type) }}</p></div>
    @can('schedule.manage')<div class="row"><a class="btn" href="{{ route('sessions.edit', $session) }}">تعديل الموعد</a>
        <form method="post" action="{{ route('sessions.status', $session) }}" data-confirm="{{ $session->status === 'cancelled' ? 'استعادة الحصة إلى الجدول؟' : 'إلغاء الحصة؟ سيُحذف حضورها ولن تُحتسب على الطلاب أو للمدرس.' }}">@csrf
            <input type="hidden" name="status" value="{{ $session->status === 'cancelled' ? 'planned' : 'cancelled' }}"><button class="btn {{ $session->status === 'cancelled' ? '' : 'danger' }}">{{ $session->status === 'cancelled' ? 'استعادة الحصة' : 'إلغاء الحصة' }}</button></form>
        @if ($session->status !== 'done')<form method="post" action="{{ route('sessions.destroy', $session) }}" data-confirm="حذف الحصة نهائياً؟">@csrf @method('DELETE')<button class="btn danger">حذف</button></form>@endif</div>@endcan</div>
@if ($session->note)<p>{{ $session->note }}</p>@endif
@if ($session->status === 'cancelled')
    <p class="blank">هذه الحصة ملغاة، ووقت القاعة متاح.</p>
@elseif ($session->date > date('Y-m-d'))
    <p class="blank">يُفتح تسجيل الحضور يوم الحصة. المسجلون: {{ $students->count() }}.</p>
@else
<form method="post" action="{{ route('sessions.attendance', $session) }}" class="card">
    @csrf
    <h2>من حضر اليوم؟</h2><p class="lead-text">الكل محدد «حاضر». اضغط على كلمة «حاضر» بجانب الغائب لتصبح «غائب»، ثم احفظ. اضغط على اسم الطالب لرؤية بياناته. يمكن تسجيل حضور الطالب حتى لو لم يدفع.</p>
    <div class="present">@forelse ($students as $s)
        @php $e = $rows->get($s->id); @endphp
        <div class="who"><details><summary><b>{{ $s->name }}</b></summary><dl>
            <dt>تاريخ التسجيل</dt><dd>{{ ar_date($e->joined_on) }}</dd><dt>الحضور</dt><dd>{{ $e->sessions_attended }} من {{ $e->sessions_total }}</dd>
            @can('payments.view')<dt>المدفوع</dt><dd>{{ money($e->paid) }}</dd><dt>المتبقي عليه</dt><dd class="{{ $e->balance > 0 ? 'bad' : 'good' }}"><b>{{ money(max(0, $e->balance)) }}</b> @include('partials.late')</dd>@endcan
            @can('students.view')<dt>رقم التواصل</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $s->phone) }}" dir="ltr">{{ $s->phone }}</a></dd>@if ($s->guardian_phone)<dt>ولي الأمر</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $s->guardian_phone) }}" dir="ltr">{{ $s->guardian_phone }}</a></dd>@endif @endcan</dl>
            @can('students.view')<a class="btn small" href="{{ route('students.show', $s) }}">ملف الطالب</a>@endcan</details>
            <label><input type="checkbox" name="present[]" value="{{ $s->id }}" aria-label="حضور {{ $s->name }}" @checked($present[$s->id] ?? true)><span class="yes">حاضر</span><span class="no">غائب</span></label></div>
    @empty<p>لا يوجد طلاب مسجلون في هذه الدورة بتاريخ الحصة.</p>@endforelse</div>
    <div class="save"><button class="btn main">حفظ الحضور</button></div>
</form>
@endif
@endsection
