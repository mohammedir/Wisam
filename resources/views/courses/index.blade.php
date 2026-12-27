@extends('layout')
@section('title', 'الدورات')
@section('content')
<div class="head"><h1>{{ $archived ? 'الدورات المؤرشفة' : 'الدورات' }}</h1><div class="row"><a class="btn" href="{{ route('courses', $archived ? [] : ['archived' => 1]) }}">{{ $archived ? 'الدورات النشطة' : 'المؤرشفة' }}</a>
    @can('courses.manage')<a class="btn main" href="{{ route('courses.create') }}">دورة جديدة</a>@endcan</div></div>
@if ($courses->isEmpty())<p class="blank">لا توجد دورات هنا.</p>@else
<table class="stack"><thead><tr><th>الدورة</th><th>المدرس</th><th>نظام الرسوم</th><th>السعر</th><th>الطلاب</th></tr></thead><tbody>
@foreach ($courses as $c)<tr><td><a href="{{ route('courses.show', $c) }}"><b>{{ $c->name }}</b></a></td><td>{{ $c->teacher->name }}</td><td>{{ config('center.billing')[$c->billing] }}{{ $c->billing === 'package' ? ' ('.$c->package_size.' حصص)' : '' }}</td><td>{{ money($c->price) }}</td><td>{{ $counts->get($c->id, 0) }}</td></tr>@endforeach
</tbody></table>@endif
@endsection
