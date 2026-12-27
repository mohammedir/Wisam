@extends('layout')
@section('title', 'الحصة')
@section('content')
<div class="head"><div><h1>{{ $session->course->name }}</h1><p class="mut">{{ ar_date($session->date, true) }}، من {{ time12($session->starts_at) }} إلى {{ time12($session->ends_at) }} · {{ $session->room->name }} · {{ $session->teacher->name }} · {{ config('center.types')[$session->type] }}</p></div>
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
    <h2>من حضر اليوم؟</h2><p class="lead-text">الكل محدد «حاضر». اضغط على اسم الطالب الغائب ليصبح «غائب»، ثم احفظ.</p>
    <div class="present">@forelse ($students as $s)<label><input type="checkbox" name="present[]" value="{{ $s->id }}" @checked($present[$s->id] ?? true)><b>{{ $s->name }}</b><span class="yes">حاضر</span><span class="no">غائب</span></label>
    @empty<p>لا يوجد طلاب مسجلون في هذه الدورة بتاريخ الحصة.</p>@endforelse</div>
    <div class="save"><button class="btn main">حفظ الحضور</button></div>
</form>
@endif
@endsection
