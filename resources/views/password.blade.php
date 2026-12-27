@extends('layout')
@section('title', 'تغيير كلمة المرور')
@section('content')
<h1>تغيير كلمة المرور</h1>
<form method="post" class="card narrow">
    @csrf
    @include('partials.field', ['field' => 'current_password', 'label' => 'كلمة المرور الحالية', 'kind' => 'password', 'attrs' => 'required autocomplete="current-password"'])
    @include('partials.field', ['field' => 'password', 'label' => 'كلمة المرور الجديدة', 'kind' => 'password', 'attrs' => 'required minlength="8" autocomplete="new-password"'])
    @include('partials.field', ['field' => 'password_confirmation', 'label' => 'تأكيد كلمة المرور الجديدة', 'kind' => 'password', 'attrs' => 'required autocomplete="new-password"'])
    <button class="btn main">حفظ</button>
</form>
@endsection
