@extends('layout')
@section('title', $title)
@section('content')
@php
    $show = fn ($v, $t) => $v === null || $v === '' ? '' : match ($t) {
        'money' => money($v, false), 'int' => number_format((float) $v), 'hours' => rtrim(rtrim(number_format((float) $v, 2), '0'), '.'), 'percent' => round($v * 100).'٪', 'date' => str_replace('-', '/', substr($v, 0, 10)), default => $v,
    };
@endphp
<div class="row no-print bar"><button type="button" class="btn main" data-print>طباعة أو حفظ PDF</button><a class="btn" href="{{ route('reports.center', ['from' => $from, 'to' => $to]) }}">رجوع</a></div>
<div class="cover"><p>{{ \App\Models\Setting::get('center_name', config('app.name')) }}</p><h1>{{ $title }}</h1><p>من {{ ar_date($from) }} إلى {{ ar_date($to) }}</p></div>
@foreach ($sheets as $sheet)
<section class="part"><h2>{{ $sheet['title'] }}</h2><p class="mut">{{ $sheet['note'] }}</p>
    @foreach ($sheet['blocks'] as $block)
        @if (! empty($block['heading']))<h3>{{ $block['heading'] }}</h3>@endif
        @if (! $block['rows'])<p class="blank">لا توجد بيانات في هذه الفترة.</p>@else
        <div class="scroll"><table class="paper"><thead><tr>@foreach ($block['columns'] as $c)<th>{{ $c[0] }}</th>@endforeach</tr></thead><tbody>
            @foreach ($block['rows'] as $row)<tr>@foreach (array_values($row) as $i => $cell)<td dir="auto">{{ is_array($cell) ? $show($cell['v'], $cell['t']) : $show($cell, $block['columns'][$i][1]) }}</td>@endforeach</tr>@endforeach</tbody>
            @if (array_filter($block['columns'], fn ($c) => ! empty($c[2])))<tfoot><tr>@foreach ($block['columns'] as $i => $c)<td>{{ ! empty($c[2]) ? $show(array_sum(array_map(fn ($r) => (float) array_values($r)[$i], $block['rows'])), $c[1]) : ($i === 0 ? 'الإجمالي' : '') }}</td>@endforeach</tr></tfoot>@endif
        </table></div>@endif
    @endforeach</section>
@endforeach
@endsection
