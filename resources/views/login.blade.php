@extends('layout')
@section('title', 'تسجيل الدخول')
@section('content')
<form method="post" action="{{ url('/login') }}" class="card login">
    @csrf
    <img src="{{ asset('icons/icon-192.png') }}" alt="" width="84" height="84">
    <h1>{{ \App\Models\Setting::get('center_name', config('app.name')) }}</h1>
    @include('partials.field', ['field' => 'email', 'label' => 'البريد الإلكتروني', 'kind' => 'email', 'attrs' => 'required autocomplete="username" dir="ltr"'])
    @include('partials.field', ['field' => 'password', 'label' => 'كلمة المرور', 'kind' => 'password', 'attrs' => 'required autocomplete="current-password" dir="ltr"'])
    <label class="check"><input type="checkbox" name="remember" value="1" @checked(! $errors->any() || old('remember'))> <span>أبقني داخل الحساب على هذا الجهاز، واحفظ البيانات للعمل بلا إنترنت</span></label>
    <p class="mut">أزل العلامة إذا كان الجهاز مشتركاً أو ليس لك.</p>
    <button class="btn main">تسجيل الدخول</button>
</form>
@endsection
