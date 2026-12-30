@extends('layout')
@section('title', 'مستحقات المدرسين')
@section('content')
<h1>رواتب المدرسين</h1><p class="lead-text">اعرف ما للمدرس وما استلمه، ثم اضغط «دفع للمدرس».</p>
<h2>بحسب الدورة</h2><p class="mut">أجر الحصص المقامة، أو النسبة من مدفوعات الطلاب الفعلية، منذ بداية كل دورة.</p>
@if ($rows->isEmpty())<p class="blank">تظهر المستحقات بعد تسجيل حضور الحصص أو مدفوعات الطلاب.</p>@else
<table class="stack"><thead><tr><th>المدرس</th><th>الدورة</th><th>الحصص</th><th>المستحق</th><th>المدفوع</th><th>المتبقي</th><th></th></tr></thead><tbody>
@foreach ($rows as $r)<tr><td><b>{{ $r->teacher->name }}</b></td><td>{{ $r->course->name }}</td><td>{{ $r->sessions }}</td><td>{{ money($r->earned) }}</td><td>{{ money($r->paid) }}</td><td>{{ money($r->balance) }}{{ $r->balance < 0 ? ' مدفوع مقدماً' : '' }}</td>
    <td>@can('payouts.manage')@include('partials.payout', ['teacher' => $r->teacher_id, 'course' => $r->course_id, 'amount' => $r->balance])@endcan</td></tr>@endforeach</tbody></table>@endif
<div class="head"><h2>الرواتب الثابتة</h2>@include('partials.month')</div>
@if ($salaried->isEmpty())<p class="blank">لا يوجد مدرس براتب شهري ثابت.</p>@else
<table class="stack"><thead><tr><th>المدرس</th><th>الراتب</th><th>صُرف</th><th>المتبقي</th><th></th></tr></thead><tbody>
@foreach ($salaried as $t)
    @php $left = round($t->monthly_salary - $paid->get($t->id, 0), 3); @endphp
    <tr><td><b>{{ $t->name }}</b></td><td>{{ money($t->monthly_salary) }}</td><td>{{ money($paid->get($t->id, 0)) }}</td><td>{{ money($left) }}</td><td>@can('payouts.manage')@include('partials.payout', ['teacher' => $t->id, 'course' => null, 'amount' => $left])@endcan</td></tr>
@endforeach</tbody></table>@endif
<h2>المصروف في {{ month_name($month) }}: {{ money($payouts->whereNull('voided_at')->sum('amount')) }}</h2>
@if ($payouts->isNotEmpty())<table class="stack"><thead><tr><th>التاريخ</th><th>المدرس</th><th>عن</th><th>المبلغ</th><th>الطريقة</th><th></th></tr></thead><tbody>
@foreach ($payouts as $p)<tr class="{{ $p->voided_at ? 'void' : '' }}"><td>{{ ar_date($p->paid_on) }}</td><td>{{ $p->teacher->name }}</td><td>{{ $p->course ? $p->course->name : 'راتب '.month_name($p->month) }}</td><td>{{ money($p->amount) }}</td><td>{{ \App\Services\Lists::name('methods', $p->method) }}</td>
    <td>@if ($p->voided_at)<em>ملغى</em>@else @can('payouts.manage')<form method="post" action="{{ route('payouts.void', $p) }}" data-confirm="إلغاء هذا الصرف؟">@csrf<button class="btn small danger">إلغاء</button></form>@endcan @endif</td></tr>@endforeach</tbody></table>@endif
@endsection
