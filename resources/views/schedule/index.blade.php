@extends('layout')
@section('title', 'الجدول')
@section('content')
@php
    $step = $view === 'week' ? 7 : 1;
    $q = fn ($d, $v = null) => route('schedule', array_filter(['date' => $d, 'view' => ($v ?? $view) === 'week' ? 'week' : null, 'room' => request('room')]));
    $span = max(1, $close - $open);
    $manage = auth()->user()->can('schedule.manage');
@endphp
<div class="head"><div><h1>جدول الحصص والقاعات</h1><p class="date">{{ $view === 'week' ? ar_date($days[0]).' – '.ar_date($days[6]) : ar_date($date, true) }}</p></div>
    @if ($manage)<a class="btn main no-print" href="{{ route('schedule.create', ['date' => $date]) }}">حجز حصة</a>@endif</div>
@if ($manage && $view === 'day' && $rooms->isNotEmpty())<p class="mut no-print">للحجز، اضغط على أي وقت فارغ تحت اسم القاعة.</p>@endif
<div class="row bar no-print">
    <a class="btn" href="{{ $q(shift_date($date, "-$step day")) }}">السابق</a><a class="btn" href="{{ $q(date('Y-m-d')) }}">اليوم</a><a class="btn" href="{{ $q(shift_date($date, "+$step day")) }}">التالي</a>
    <form class="row" data-auto><input type="date" name="date" value="{{ $date }}" aria-label="التاريخ">
        <select name="view" aria-label="طريقة العرض"><option value="day">يوم</option><option value="week" @selected($view === 'week')>أسبوع</option></select>
        <select name="room" aria-label="القاعة"><option value="">كل القاعات</option>@foreach ($rooms as $r)<option value="{{ $r->id }}" @selected(request('room') == $r->id)>{{ $r->name }}</option>@endforeach</select>
        <noscript><button class="btn">عرض</button></noscript></form>
    <button type="button" class="btn" data-print>طباعة</button>
</div>
@if ($rooms->isEmpty())
    <p class="blank">أضف قاعات المركز أولاً ليظهر الجدول. @can('rooms.manage')<a href="{{ route('rooms') }}">إضافة القاعات</a>@endcan</p>
@elseif ($view === 'week')
    <div class="week">@foreach ($days as $d)
        <section class="{{ $d === date('Y-m-d') ? 'now' : '' }}"><h2><a href="{{ $q($d, 'day') }}">{{ day_name($d) }}</a> <span class="mut">{{ (int) substr($d, 8) }}</span></h2>
            @foreach ($sessions->where('date', $d) as $s)
                <a class="ev {{ $s->status }}" href="{{ $q($d, 'day') }}"><b>{{ $s->course->name }}</b>{{ time12($s->starts_at) }} – {{ time12($s->ends_at) }}<br>{{ $s->room->name }}</a>
            @endforeach</section>
    @endforeach</div>
@else
    @php $shown = request('room') ? $rooms->where('id', (int) request('room')) : $rooms; @endphp
    <div class="scroll"><div class="grid" style="--rooms:{{ $shown->count() }};--hours:{{ $span }}">
        <div class="hours"><i></i>@for ($h = $open; $h < $close; $h++)<span>{{ time12(sprintf('%02d:00', $h)) }}</span>@endfor</div>
        @foreach ($shown as $r)
            <div class="room"><h2>{{ $r->name }}</h2><div class="track">
                @for ($h = $open; $h < $close; $h++)
                    @if ($manage && $r->active)<a class="cell" href="{{ route('schedule.create', ['date' => $date, 'room_id' => $r->id, 'starts_at' => sprintf('%02d:00', $h), 'ends_at' => sprintf('%02d:00', min(23, $h + 1))]) }}" aria-label="احجز {{ $r->name }} الساعة {{ $h }}"></a>@else<span class="cell"></span>@endif
                @endfor
                @foreach ($sessions->where('room_id', $r->id)->where('status', '!=', 'cancelled') as $s)
                    @php
                        $top = (to_minutes($s->starts_at) - $open * 60) / ($span * 60) * 100;
                        $url = auth()->user()->can('attendance.manage') ? route('sessions.show', $s) : ($manage ? route('sessions.edit', $s) : null);
                    @endphp
                    <a class="slot {{ $s->status }}" style="top:{{ round($top, 3) }}%;height:{{ round($s->minutes() / ($span * 60) * 100, 3) }}%" @if ($url) href="{{ $url }}" @endif><b>{{ $s->course->name }}</b><span>{{ time12($s->starts_at) }} – {{ time12($s->ends_at) }}</span><span>{{ $s->teacher->name }}</span></a>
                @endforeach
            </div></div>
        @endforeach
    </div></div>
    @if ($sessions->where('status', 'cancelled')->isNotEmpty())<h2>حصص ملغاة</h2><div class="list">@foreach ($sessions->where('status', 'cancelled') as $s)@include('partials.session') @endforeach</div>@endif
@endif
@endsection
