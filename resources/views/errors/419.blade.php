@extends('layout')
@section('title', 'انتهت الجلسة')
@section('content')<h1>انتهت صلاحية الصفحة</h1><p>أعد فتح الصفحة ثم حاول مرة أخرى.</p><p><a class="btn" href="{{ url('/') }}">الرئيسية</a></p>@endsection
