@extends('layout')
@section('title', 'قوائم النظام')
@section('content')
<h1>قوائم النظام</h1><p class="lead-text">أضف البنود التي تظهر في القوائم المنسدلة، أو عدّل أسماءها، أو أوقف ما لا تحتاجه.</p>
<nav class="row bar" aria-label="القوائم">@foreach (\App\Services\Lists::LISTS as $list => [$title, $about])<a class="btn" href="#{{ $list }}">{{ $title }}</a>@endforeach</nav>
@foreach (\App\Services\Lists::LISTS as $list => [$title, $about])
<section class="card" id="{{ $list }}"><div><h2>{{ $title }}</h2><p class="mut">{{ $about }}</p></div>
    <form method="post" action="{{ route('lists.store', ['list' => $list]) }}" class="inline">@csrf
        <label><span>بند جديد</span><input name="name" maxlength="60" required placeholder="{{ ['expenses' => 'مصاريف إدارية', 'methods' => 'محفظة إلكترونية', 'types' => 'ورشة عمل', 'grades' => 'ثالث متوسط', 'areas' => 'حي النور'][$list] }}"></label>
        @if ($list === 'methods')<label class="check"><input type="checkbox" name="needs_account" value="1"> تحتاج اسم الحساب المحوَّل منه</label>@endif
        <button class="btn main">إضافة</button></form>
    <div>@forelse (\App\Services\Lists::items($list) as $item)
        <details class="item"><summary><b>{{ $item->name }}</b><span>{{ $used[$item->id] ? 'مستخدم '.$used[$item->id].' مرة' : 'غير مستخدم بعد' }}</span>@if ($item->needs_account)<span>مع اسم الحساب</span>@endif @if (! $item->active)<em>موقوف</em>@endif <i class="hint">تعديل</i></summary>
            <form method="post" action="{{ route('lists.update', ['item' => $item->id]) }}" class="inline">@csrf @method('PUT')
                <label><span>الاسم</span><input name="name" value="{{ $item->name }}" maxlength="60" required></label>
                @if ($list === 'methods')<label class="check"><input type="checkbox" name="needs_account" value="1" @checked($item->needs_account)> تحتاج اسم الحساب</label>@endif
                <label class="check"><input type="checkbox" name="active" value="1" @checked($item->active)> يظهر في القائمة</label><button class="btn main">حفظ</button></form>
            <form method="post" action="{{ route('lists.destroy', ['item' => $item->id]) }}" data-confirm="حذف «{{ $item->name }}» من القائمة؟">@csrf @method('DELETE')<button class="btn small danger">حذف</button></form></details>
    @empty<p class="blank">لا توجد بنود بعد.</p>@endforelse</div></section>
@endforeach
@endsection
