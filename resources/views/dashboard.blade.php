@extends('layout')
@section('title', 'الرئيسية')
@section('content')
@php
    $tiles = array_filter([
        ['students.create', 'تسجيل طالب جديد', 'students.manage', 'students'],
        ['payments', 'استلام دفعة من طالب', 'payments.manage', 'payments'],
        ['messages', 'إرسال رسائل للطلاب', 'messages.send', 'messages'],
        ['schedule.create', 'حجز قاعة لحصة', 'schedule.manage', 'schedule'],
        ['payouts', 'دفع راتب مدرس', 'payouts.manage', 'payouts'],
        ['expenses', 'تسجيل مصروف', 'expenses.manage', 'expenses'],
        ['reports', 'معرفة الأرباح', 'reports.view', 'reports'],
        ['reports.center', 'تصدير تقرير Excel', 'reports.export', 'download'],
        ['students', 'بحث عن طالب', 'students.view', 'search'],
    ], fn ($t) => auth()->user()->can($t[2]) && ($t[0] !== 'payments' || auth()->user()->can('payments.view')) && ($t[0] !== 'messages' || auth()->user()->can('students.view')) && ($t[0] !== 'payouts' || auth()->user()->can('payouts.view')));
@endphp
<div class="hello"><h1>مرحباً {{ auth()->user()->name }}</h1><p class="date">{{ ar_date(date('Y-m-d'), true) }}</p></div>
@if ($setup)
<section class="setup"><h2>جهّز المركز في 5 خطوات</h2>
    <ol>@foreach ($setup as $i => [$name, $text, $link, $done])<li class="{{ $done ? 'done' : '' }}"><a href="{{ route($link) }}"><b>{{ $name }}</b><span>{{ $done ? 'تم' : $text }}</span></a></li>@endforeach</ol></section>
@endif
@if ($tiles)
<h2>ماذا تريد أن تفعل؟</h2>
<div class="tiles">@foreach ($tiles as [$link, $name, $ability, $picture])<a href="{{ route($link) }}">{!! icon($picture) !!}<b>{{ $name }}</b></a>@endforeach</div>
@endif
@if ($today !== null)
    <h2>حصص اليوم</h2>
    <div class="list">@forelse ($today as $s)@include('partials.session') @empty<p class="blank">لا توجد حصص اليوم.</p>@endforelse</div>
@endif
@if ($late !== null && $late->isNotEmpty())
    <h2>حصص سابقة لم يُسجَّل حضورها</h2>
    <div class="list">@foreach ($late as $s)<p class="mut day">{{ ar_date($s->date, true) }}</p>@include('partials.session') @endforeach</div>
@endif
@if ($report || $debts !== null || $owed !== null)
    <h2>حسابات {{ month_name(date('Y-m')) }}</h2>
    <div class="figs">
        @if ($report)<div><span>الربح الصافي هذا الشهر</span><b class="{{ $report['net'] < 0 ? 'bad' : '' }}">{{ money($report['net']) }}</b></div><div><span>استلمنا من الطلاب</span><b>{{ money($report['revenue']) }}</b></div>@endif
        @if ($debts !== null)<div><span>باقٍ على الطلاب</span><b>{{ money($debts->sum('balance')) }}</b></div>@endif
        @if ($owed !== null)<div><span>باقٍ للمدرسين</span><b>{{ money($owed) }}</b></div>@endif
    </div>
@endif
@if ($debts !== null && $debts->isNotEmpty())
    <h2>طلاب عليهم رسوم</h2>
    <table class="stack"><thead><tr><th>الطالب</th><th>الدورة</th><th>المتبقي</th><th></th></tr></thead><tbody>
    @foreach ($debts->take(6) as $e)<tr><td><b>{{ $e->student->name }}</b></td><td>{{ $e->course->name }}</td><td class="bad">{{ money($e->balance) }} @include('partials.late')</td><td>@can('payments.manage')@include('partials.pay')@endcan</td></tr>@endforeach</tbody></table>
@endif
@endsection
