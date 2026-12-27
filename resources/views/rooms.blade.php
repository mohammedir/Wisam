@extends('layout')
@section('title', 'القاعات')
@section('content')
<h1>القاعات</h1><p class="lead-text">أضف قاعات المركز هنا لتتمكن من حجز الحصص فيها.</p>
<form method="post" action="{{ route('rooms.store') }}" class="card inline">@csrf
    @include('partials.field', ['field' => 'name', 'label' => 'اسم القاعة', 'attrs' => 'required placeholder="القاعة 1"'])
    @include('partials.field', ['field' => 'capacity', 'label' => 'السعة (اختياري)', 'kind' => 'number'])
    <button class="btn main">إضافة قاعة</button></form>
<p class="mut">عدد القاعات العاملة: {{ $rooms->where('active', true)->count() }}. تُستخدم السعة لاستبعاد القاعات الصغيرة من البدائل المقترحة.</p>
@foreach ($rooms as $r)
    <details class="item"><summary title="اضغط للتعديل"><b>{{ $r->name }}</b><span>{{ $r->capacity ? 'تتسع لـ '.$r->capacity : 'السعة غير محددة' }}</span><span>{{ $next->get($r->id, 0) }} حصة قادمة</span>@if (! $r->active)<em>متوقفة</em>@endif</summary>
        <form method="post" action="{{ route('rooms.update', $r) }}" class="inline">@csrf @method('PUT')
            <label><span>اسم القاعة</span><input name="name" value="{{ $r->name }}" required></label><label><span>السعة</span><input type="number" name="capacity" value="{{ $r->capacity }}"></label>
            <label class="check"><input type="checkbox" name="active" value="1" @checked($r->active)> متاحة للحجز</label><button class="btn main">حفظ</button></form>
        <form method="post" action="{{ route('rooms.destroy', $r) }}" data-confirm="حذف القاعة؟">@csrf @method('DELETE')<button class="btn danger">حذف القاعة</button></form></details>
@endforeach
@endsection
