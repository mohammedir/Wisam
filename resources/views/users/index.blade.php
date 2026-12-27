@extends('layout')
@section('title', 'المستخدمون')
@section('content')
@php $labels = array_merge(...array_values(config('center.permissions'))); @endphp
<div class="head"><h1>المستخدمون والصلاحيات</h1><a class="btn main" href="{{ route('users.create') }}">مستخدم جديد</a></div>
<table class="stack"><thead><tr><th>الاسم</th><th>البريد</th><th>الصلاحيات</th><th>الحالة</th></tr></thead><tbody>
@foreach ($users as $u)<tr><td><a href="{{ route('users.edit', $u) }}"><b>{{ $u->name }}</b></a></td><td><span dir="ltr">{{ $u->email }}</span></td><td>{{ $u->is_admin ? 'مدير، كل الصلاحيات' : (implode('، ', array_map(fn ($p) => $labels[$p] ?? $p, $u->permissions ?? [])) ?: 'بلا صلاحيات') }}@if ($u->teacher && ! $u->is_admin)<small class="mut"> حصص {{ $u->teacher->name }} فقط</small>@endif</td><td>{{ $u->active ? 'نشط' : 'موقوف' }}</td></tr>@endforeach</tbody></table>
@endsection
