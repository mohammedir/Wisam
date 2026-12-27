@extends('layout')
@section('title', 'غير مسموح')
@section('content')<h1>لا تملك صلاحية لهذه الصفحة</h1><p>اطلب من مدير النظام إضافة الصلاحية إلى حسابك.</p><p><a class="btn" href="{{ url('/') }}">الرئيسية</a></p>@endsection
