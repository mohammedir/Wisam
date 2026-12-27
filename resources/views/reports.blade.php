@extends('layout')
@section('title', 'الأرباح والتقارير')
@section('content')
@php
    $year = date('Y');
    $last = shift_date(date('Y-m-01'), '-1 day');
    $presets = ['هذا الشهر' => [date('Y-m-01'), date('Y-m-t')], 'الشهر الماضي' => [substr($last, 0, 8).'01', $last], 'هذه السنة' => [$year.'-01-01', $year.'-12-31']];
    $top = max(1, ...array_map(fn ($m) => max($m['in'], $m['out']), array_values($r['months'])));
    $best = max(1, $r['courses']->max('profit') ?? 1);
@endphp
<div class="head"><div><h1>الأرباح والتقارير</h1><p class="mut">من {{ ar_date($from) }} إلى {{ ar_date($to) }}</p></div><div class="row no-print">@can('reports.export')<a class="btn main" href="{{ route('reports.center', ['from' => $from, 'to' => $to]) }}">تصدير التقارير</a>@endcan<button type="button" class="btn" data-print>طباعة</button></div></div>
<form class="row bar no-print">@foreach ($presets as $label => $p)<a class="btn {{ [$from, $to] === $p ? 'on' : '' }}" href="{{ route('reports', ['from' => $p[0], 'to' => $p[1]]) }}">{{ $label }}</a>@endforeach
    <input type="date" name="from" value="{{ $from }}" aria-label="من"><input type="date" name="to" value="{{ $to }}" aria-label="إلى"><button class="btn">عرض</button></form>
<div class="figs"><div class="lead"><span>صافي الربح</span><b class="{{ $r['net'] < 0 ? 'bad' : '' }}">{{ money($r['net']) }}</b></div><div><span>المحصّل من الطلاب</span><b>{{ money($r['revenue']) }}</b></div><div><span>المدفوع للمدرسين</span><b>{{ money($r['payouts']) }}</b></div><div><span>المصروفات</span><b>{{ money($r['expenses']) }}</b></div></div>
<p class="mut">صافي الربح = ما حُصّل فعلاً − ما صُرف فعلاً للمدرسين والمصروفات في هذه الفترة.</p>
@if (count($r['months']) > 1)
<h2>الدخل والصرف بالشهر</h2><div class="bars">@foreach ($r['months'] as $m => $x)<div><span>{{ month_name($m) }}</span><i><u class="in" style="width:{{ round($x['in'] / $top * 100, 1) }}%"></u><u class="out" style="width:{{ round($x['out'] / $top * 100, 1) }}%"></u></i><small>دخل {{ money($x['in']) }}<br>صرف {{ money($x['out']) }}</small></div>@endforeach</div>
@endif
<h2>الدورات الأكثر ربحاً</h2>
@if ($r['courses']->isEmpty())<p class="blank">لا حركة في هذه الفترة.</p>@else
<p class="mut">ربح الدورة = المحصّل منها − ما استحقه مدرسها عنها، قبل الرواتب الثابتة والمصروفات العامة.</p>
<table class="stack"><thead><tr><th>الدورة</th><th>المحصّل</th><th>مستحق المدرس</th><th>صُرف للمدرس</th><th>الحصص</th><th>الساعات</th><th>الربح</th></tr></thead><tbody>
@foreach ($r['courses'] as $c)<tr><td><b>{{ $c->name }}</b><small class="mut"> {{ $c->teacher }}</small><div class="meter"><u style="width:{{ max(0, round($c->profit / $best * 100)) }}%"></u></div></td><td>{{ money($c->revenue) }}</td><td>{{ money($c->cost) }}</td><td>{{ money($c->paid) }}</td><td>{{ $c->sessions }}</td><td>{{ $c->hours }}</td><td><b class="{{ $c->profit < 0 ? 'bad' : '' }}">{{ money($c->profit) }}</b></td></tr>@endforeach</tbody></table>@endif
<h2>أوقات العمل: {{ $r['hours'] }} ساعة في {{ $r['sessions'] }} حصة</h2>
@if ($r['sessions'])
@php
    $hoursUsed = array_merge(...array_map('array_keys', array_values($r['peak'])));
    $lo = min($hoursUsed); $hi = max($hoursUsed);
    $peakMax = max(array_map('max', $r['peak']));
@endphp
<div class="two"><section><h3>ساعات كل قاعة</h3><div class="bars one">@foreach ($r['by_room'] as $name => $h)<div><span>{{ $name }}</span><i><u style="width:{{ round($h / $r['by_room']->max() * 100) }}%"></u></i><small>{{ $h }} ساعة</small></div>@endforeach</div></section>
<section><h3>ساعات كل مدرس</h3><div class="bars one">@foreach ($r['by_teacher'] as $name => $h)<div><span>{{ $name }}</span><i><u style="width:{{ round($h / $r['by_teacher']->max() * 100) }}%"></u></i><small>{{ $h }} ساعة</small></div>@endforeach</div></section></div>
<h3>أوقات الذروة (ساعات عمل القاعات)</h3><div class="scroll"><table class="heat"><thead><tr><th></th>@for ($h = $lo; $h <= $hi; $h++)<th>{{ time12(sprintf('%02d:00', $h)) }}</th>@endfor</tr></thead><tbody>
@foreach (weekdays() as $d => $name)<tr><th>{{ $name }}</th>@for ($h = $lo; $h <= $hi; $h++)
    @php $v = $r['peak'][$d][$h] ?? 0; @endphp
    <td style="--p:{{ round($v / $peakMax * 85) }}%" class="{{ $v / $peakMax > .5 ? 'hot' : '' }}">{{ $v ? round($v, 1) : '' }}</td>@endfor</tr>@endforeach</tbody></table></div>
@endif

@endsection
