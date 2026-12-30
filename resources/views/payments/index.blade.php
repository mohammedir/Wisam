@extends('layout')
@section('title', 'مدفوعات الطلاب')
@section('content')
@php
    $picked = (int) old('enrollment_id', request('enrollment'));
    $row = $rows->firstWhere('id', $picked);
@endphp
<h1>رسوم الطلاب</h1>
@can('payments.manage')
@if ($rows->isEmpty())<p class="blank">سجّل طالباً في دورة أولاً، ثم يمكنك استلام الدفعات منه.</p>@else
<form method="post" action="{{ route('payments.store') }}" class="card" id="pay">@csrf<h2>استلام دفعة</h2><div class="fields">
    <label class="wide"><span>الطالب <i class="need">مطلوب</i></span><select name="enrollment_id" id="enrollment_id" required data-balance data-search="اكتب اسم الطالب"><option value="">اختر</option>@foreach ($rows as $e)<option value="{{ $e->id }}" data-b="{{ max(0, $e->balance) }}" data-due="{{ $e->balance > 0 ? $e->next_due : '' }}" @selected($picked === $e->id)>{{ $e->student->name }} – {{ $e->course->name }}{{ $e->balance > 0 ? ' (عليه '.money($e->balance).')' : '' }}</option>@endforeach</select></label>
    <p class="wide timing" id="timing" role="status" hidden></p>
    @include('partials.field', ['field' => 'amount', 'label' => 'المبلغ المستلم', 'kind' => 'number', 'value' => $row && $row->balance > 0 ? $row->balance : '', 'attrs' => 'required min="0"'])
    @include('partials.field', ['field' => 'method', 'label' => 'كيف دفع؟', 'kind' => 'choice', 'options' => \App\Services\Lists::options('methods')])
    @include('partials.field', ['field' => 'payer_account', 'label' => 'اسم الحساب الذي حُوّل منه المبلغ', 'attrs' => 'maxlength="150" data-when="method='.implode(',', \App\Services\Lists::accounts()).'"'])</div>
    <details class="more" @if (old('note') || $errors->has('paid_on')) open @endif><summary>تغيير التاريخ أو إضافة ملاحظة (اختياري)</summary><div class="fields">
    @include('partials.field', ['field' => 'paid_on', 'label' => 'التاريخ', 'kind' => 'date', 'value' => date('Y-m-d'), 'attrs' => 'max="'.date('Y-m-d').'"'])
    @include('partials.field', ['field' => 'note', 'label' => 'ملاحظة'])</div></details>
    <div class="save"><button class="btn main">حفظ الدفعة وعرض الإيصال</button></div></form>@endif
@endcan
<div class="head"><h2>الباقي على الطلاب: <span class="bad">{{ money($debts->sum('balance')) }}</span></h2>@can('messages.send')@can('students.view')@if ($debts->isNotEmpty())<a class="btn" href="{{ route('messages', ['owing' => 1]) }}">{!! icon('messages') !!}إرسال تذكير بالرسوم</a>@endif @endcan @endcan</div>
@if ($debts->isEmpty())<p class="blank">لا توجد رسوم مستحقة.</p>@else
<table class="stack"><thead><tr><th>الطالب</th><th>رقم التواصل</th><th>الدورة</th><th>المستحق</th><th>المدفوع</th><th>المتبقي</th><th>التأخير</th><th></th></tr></thead><tbody>
@foreach ($debts as $e)<tr><td>{{ $e->student->name }}</td><td><span dir="ltr">{{ $e->student->phone }}</span></td><td>{{ $e->course->name }}</td><td>{{ money($e->due) }}</td><td>{{ money($e->paid) }}</td><td class="bad">{{ money($e->balance) }}</td><td>@include('partials.late')</td><td>@can('payments.manage')@include('partials.pay')@endcan</td></tr>@endforeach</tbody></table>@endif
<div class="head"><h2>استلمنا هذا الشهر: {{ money($payments->whereNull('voided_at')->sum('amount')) }}</h2>@include('partials.month')</div>
@include('partials.payments')
@endsection
