@extends('layout')
@section('title', 'المصروفات')
@section('content')
<div class="head"><h1>المصروفات</h1>@include('partials.month')</div>
<form method="post" action="{{ route('expenses.store') }}" class="card inline">@csrf
    @include('partials.field', ['field' => 'title', 'label' => 'البيان', 'attrs' => 'required'])
    @include('partials.field', ['field' => 'category', 'label' => 'التصنيف', 'kind' => 'select', 'options' => \App\Services\Lists::options('expenses')])
    @include('partials.field', ['field' => 'amount', 'label' => 'المبلغ', 'kind' => 'number', 'attrs' => 'required min="0"'])
    @include('partials.field', ['field' => 'spent_on', 'label' => 'التاريخ', 'kind' => 'date', 'value' => date('Y-m-d'), 'attrs' => 'required'])
    <button class="btn main">إضافة</button></form>
@can('settings.manage')<p class="mut">لإضافة تصنيف جديد افتح <a href="{{ route('lists') }}#expenses">قوائم النظام</a>.</p>@endcan
<h2>الإجمالي: {{ money($expenses->sum('amount')) }}</h2>
@if ($expenses->isEmpty())<p class="blank">لا مصروفات في هذا الشهر.</p>@else<table class="stack"><thead><tr><th>التاريخ</th><th>البيان</th><th>التصنيف</th><th>المبلغ</th><th></th></tr></thead><tbody>
@foreach ($expenses as $x)<tr><td>{{ ar_date($x->spent_on) }}</td><td>{{ $x->title }}</td><td>{{ $x->category }}</td><td>{{ money($x->amount) }}</td><td><form method="post" action="{{ route('expenses.destroy', $x) }}" data-confirm="حذف المصروف؟">@csrf @method('DELETE')<button class="btn small danger">حذف</button></form></td></tr>@endforeach</tbody></table>@endif
@endsection
