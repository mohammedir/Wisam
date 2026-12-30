@extends('layout')
@section('title', 'الإعدادات')
@section('content')
@php $s = fn ($k, $d = '') => \App\Models\Setting::get($k, $d); @endphp
<div class="head"><h1>إعدادات المركز</h1><a class="btn" href="{{ route('lists') }}">قوائم النظام</a></div>
<form method="post" action="{{ route('settings.update') }}" class="card">@csrf @method('PUT')<div class="fields">
    @include('partials.field', ['field' => 'center_name', 'label' => 'اسم المركز', 'value' => $s('center_name', config('app.name')), 'attrs' => 'required'])
    @include('partials.field', ['field' => 'phone', 'label' => 'الهاتف (يظهر في الإيصال)', 'value' => $s('phone'), 'attrs' => 'dir="ltr"'])
    @include('partials.field', ['field' => 'currency', 'label' => 'العملة', 'kind' => 'select', 'options' => array_map(fn ($c) => $c[0], config('center.currencies')), 'value' => $s('currency', 'SAR')])
    @include('partials.field', ['field' => 'dial', 'label' => 'مفتاح الدولة لأرقام الطلاب', 'kind' => 'select', 'options' => ['' => 'غير محدد'] + config('center.dials'), 'value' => $s('dial'), 'hint' => 'يُستخدم عند إرسال الرسائل'])
    <div class="pair">@include('partials.field', ['field' => 'opens_at', 'label' => 'بداية الدوام', 'kind' => 'clock', 'value' => $s('opens_at', '08:00'), 'attrs' => 'required'])
    @include('partials.field', ['field' => 'closes_at', 'label' => 'نهاية الدوام', 'kind' => 'clock', 'value' => $s('closes_at', '22:00'), 'attrs' => 'required'])</div></div>
    <p class="mut">تُقترح الأوقات البديلة ضمن ساعات الدوام. تغيير العملة يغيّر الرمز فقط ولا يحوّل المبالغ.</p><button class="btn main">حفظ</button></form>
@endsection
