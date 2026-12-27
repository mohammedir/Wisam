@extends('layout')
@section('title', 'إيصال')
@section('content')
@php $phone = \App\Models\Setting::get('phone'); @endphp
<article class="card receipt"><h1>{{ \App\Models\Setting::get('center_name', config('app.name')) }}</h1>@if ($phone)<p dir="ltr">{{ $phone }}</p>@endif
    <h2>إيصال استلام رقم {{ $payment->id }}</h2>@if ($payment->voided_at)<p class="bad"><b>ملغى</b></p>@endif
    <dl><dt>الطالب</dt><dd>{{ $payment->student->name }}</dd><dt>الدورة</dt><dd>{{ $payment->course->name }}</dd><dt>المبلغ</dt><dd><b>{{ money($payment->amount) }}</b></dd><dt>الطريقة</dt><dd>{{ config('center.methods')[$payment->method] }}</dd><dt>التاريخ</dt><dd>{{ ar_date($payment->paid_on) }}</dd>
        @if ($payment->note)<dt>ملاحظة</dt><dd>{{ $payment->note }}</dd>@endif<dt>المتبقي حالياً</dt><dd>{{ money(max(0, $balance)) }}</dd><dt>المستلم</dt><dd>{{ $payment->user?->name ?? '—' }}</dd></dl></article>
<div class="row no-print center"><button type="button" class="btn main" data-print>طباعة أو حفظ PDF</button><a class="btn" href="{{ route('payments') }}">مدفوعات الطلاب</a></div>
@endsection
