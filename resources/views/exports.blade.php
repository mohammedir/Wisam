@extends('layout')
@section('title', 'تصدير التقارير')
@section('content')
@php
    $last = shift_date(date('Y-m-01'), '-1 day');
    $q = intdiv((int) date('n') - 1, 3) * 3 + 1;
    $start = sprintf('%s-%02d-01', date('Y'), $q);
    $periods = [
        'هذا الشهر' => [date('Y-m-01'), date('Y-m-t')], 'الشهر الماضي' => [substr($last, 0, 8).'01', $last],
        'هذا الربع' => [$start, shift_date(shift_date($start, '+3 month'), '-1 day')], 'هذه السنة' => [date('Y').'-01-01', date('Y').'-12-31'],
    ];
@endphp
<h1>تصدير التقارير</h1><p class="lead-text">اختر الفترة ونوع التقرير، ثم نزّله ملف Excel مرتباً، أو اعرضه للطباعة.</p>
<form action="{{ route('reports.download') }}" class="card" id="reports" data-download>
    <h2>1. عن أي فترة؟</h2>
    <div class="row">@foreach ($periods as $label => $p)<button type="button" class="btn {{ [$from, $to] === $p ? 'on' : '' }}" data-period="{{ implode(',', $p) }}">{{ $label }}</button>@endforeach</div>
    <div class="fields"><label><span>من تاريخ</span><input type="date" name="from" value="{{ $from }}" required></label><label><span>إلى تاريخ</span><input type="date" name="to" value="{{ $to }}" required></label></div>
    <h2>2. أي تقرير؟</h2>
    <div class="cards">@foreach (\App\Services\Reports::PRESETS as $k => [$name, $text, $parts])<label><input type="radio" name="preset" value="{{ $k }}" @checked($k === 'full')><span><b>{{ $name }}</b>{{ $text }}</span></label>@endforeach
        <label><input type="radio" name="preset" value="custom"><span><b>اختيار الأقسام بنفسي</b>حدّد ما تريده فقط</span></label></div>
    <fieldset id="parts" hidden><legend>أقسام التقرير</legend><div class="ticks">@foreach (\App\Services\Reports::PARTS as $k => $name)<label class="check"><input type="checkbox" name="parts[]" value="{{ $k }}"> {{ $name }}</label>@endforeach</div></fieldset>
    <p class="mut">في ملف Excel يظهر كل قسم في ورقة مستقلة. الرسوم المستحقة ومستحقات المدرسين تُحسب حتى اليوم مهما كانت الفترة.</p>
    <div class="save"><button class="btn main" name="format" value="excel">{!! icon('download') !!}تنزيل ملف Excel</button><button class="btn" name="format" value="print" formtarget="_blank">عرض للطباعة أو PDF</button></div>
</form>
@endsection
