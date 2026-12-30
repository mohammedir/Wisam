@php
    $center = \App\Models\Setting::get('center_name', config('app.name'));
    $menu = [
        '' => [['dashboard', 'الرئيسية', null, 'home']],
        'العمل اليومي' => [['schedule', 'جدول الحصص', 'schedule.view', 'schedule'], ['students', 'الطلاب', 'students.view', 'students'], ['payments', 'رسوم الطلاب', 'payments.view', 'payments'], ['messages', 'رسائل الطلاب', 'messages.send', 'messages']],
        'الحسابات' => [['payouts', 'رواتب المدرسين', 'payouts.view', 'payouts'], ['expenses', 'المصروفات', 'expenses.manage', 'expenses'], ['reports', 'الأرباح والتقارير', 'reports.view', 'reports'], ['reports.center', 'تصدير التقارير', 'reports.export', 'download']],
        'تجهيز المركز' => [['courses', 'الدورات', 'courses.view', 'courses'], ['teachers', 'المدرسون', 'teachers.manage', 'teachers'], ['rooms', 'القاعات', 'rooms.manage', 'rooms'], ['users', 'المستخدمون', 'users.manage', 'users'], ['lists', 'قوائم النظام', 'settings.manage', 'lists'], ['settings', 'الإعدادات', 'settings.manage', 'settings']],
    ];
    $menu = auth()->user() ? array_filter(array_map(fn ($items) => array_filter($items, fn ($i) => (! $i[2] || auth()->user()->can($i[2])) && ($i[0] !== 'messages' || auth()->user()->can('students.view'))), $menu)) : [];
    $here = fn ($route) => $route === 'reports' ? request()->routeIs('reports') : request()->routeIs($route) || request()->routeIs($route.'.*') || ($route === 'schedule' && request()->routeIs('sessions.*'));
    $quick = array_slice(array_merge($menu[''] ?? [], $menu['العمل اليومي'] ?? [], $menu['الحسابات'] ?? []), 0, 4);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') – {{ $center }}</title>
    <meta name="theme-color" content="#7d1535">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Alexandria:wght@500;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="{{ asset('app.css') }}?v=8">
</head>
<body>
@auth
<header class="no-print">
    <div class="brand"><img src="{{ asset('icons/icon-192.png') }}" alt="" width="40" height="40"><b>{{ $center }}</b>
        <button type="button" class="btn menu" data-menu aria-expanded="false" aria-controls="nav">{!! icon('more') !!} القائمة</button></div>
    <nav id="nav" aria-label="الأقسام">
        @foreach ($menu as $group => $items)
            @if ($group)<h2>{{ $group }}</h2>@endif
            @foreach ($items as [$route, $label, $ability, $picture])
                <a href="{{ route($route) }}" @if ($here($route)) aria-current="page" @endif>{!! icon($picture) !!}{{ $label }}</a>
            @endforeach
        @endforeach
        <div class="me">
            <span>{{ auth()->user()->name }}</span>
            <button type="button" id="install" hidden>تثبيت التطبيق على هذا الجهاز</button>
            <a href="{{ route('help') }}" @if ($here('help')) aria-current="page" @endif>{!! icon('help') !!}المساعدة</a>
            <button type="button" data-zoom>تكبير الخط</button>
            <a href="{{ route('password') }}">تغيير كلمة المرور</a>
            <a href="{{ asset('offline.html') }}#sync">العمل بلا إنترنت والمزامنة</a>
            <form method="post" action="{{ route('logout') }}" data-logout>@csrf<button>تسجيل الخروج</button></form>
        </div>
    </nav>
</header>
<div class="tabs no-print" role="navigation" aria-label="الوصول السريع">
    @foreach ($quick as [$route, $label, $ability, $picture])
        <a href="{{ route($route) }}" @if ($here($route)) aria-current="page" @endif>{!! icon($picture) !!}<span>{{ $label }}</span></a>
    @endforeach
    <button type="button" data-menu aria-expanded="false" aria-controls="nav">{!! icon('more') !!}<span>المزيد</span></button>
</div>
@endauth
<main>
    @auth<p id="sync-strip" class="msg no-print" role="status" hidden><a href="{{ asset('offline.html') }}#sync"></a></p>@endauth
    @auth @if (request()->routeIs('dashboard'))<p id="ready" class="ready" role="status" hidden></p>@endif @endauth
    @if (session('ok'))<p class="msg ok" role="status">{{ session('ok') }}</p>@endif
    @if ($errors->any())
        <div class="msg err" role="alert">@foreach (array_unique($errors->all()) as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    @yield('content')
</main>
<dialog id="ask"><p></p><div class="row"><button type="button" class="btn main" value="yes">نعم، متابعة</button><button type="button" class="btn" value="no">لا، رجوع</button></div></dialog>
<script src="{{ asset('sync.js') }}?v=8"></script>
<script src="{{ asset('app.js') }}?v=8"></script>
@yield('scripts')
</body>
</html>
