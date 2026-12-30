@extends('layout')
@section('title', $session ? 'تعديل الحصة' : 'حجز حصة')
@section('content')
@php
    $val = fn ($k, $d = '') => $session ? $session->$k : request($k, $d);
    $suggest = session('suggest');
    $list = fn ($items) => collect($items)->mapWithKeys(fn ($i) => [$i->id => $i->name])->all();
    $courseList = $list($courses); $roomList = $list($rooms); $teacherList = $list($teachers);
    if ($session) {
        $courseList += [$session->course_id => $session->course->name];
        $roomList += [$session->room_id => $session->room->name];
        $teacherList += [$session->teacher_id => $session->teacher->name];
    }
@endphp
<h1>{{ $session ? 'تعديل الحصة' : 'حجز حصة في قاعة' }}</h1>
@if (! $courseList || ! $roomList)
    <p class="blank">تحتاج إلى قاعة ودورة واحدة على الأقل قبل الحجز.</p>
@else
@if (session('conflicts'))
<section class="clash" role="alert"><h2>هذا الوقت محجوز</h2>
    @if (session('date_count') > 1)<p>التعارض في {{ session('conflict_count') }} من {{ session('date_count') }} موعد.</p>@endif
    <ul>@foreach (session('conflicts') as $c)<li><b>{{ $c['why'] }}:</b> {{ $c['text'] }}</li>@endforeach</ul>
    <h3>أوقات متاحة بدلاً منه، اضغط على ما يناسبك</h3>
    @php $groups = ['same_room' => 'القاعة نفسها في وقت آخر', 'other_rooms' => 'قاعات أخرى', 'other_days' => 'الوقت نفسه في يوم آخر']; @endphp
    @foreach ($groups as $key => $label)
        @if (! empty($suggest[$key]))<div class="alts"><span>{{ $label }}</span>@foreach ($suggest[$key] as $a)
            <button type="button" class="btn" data-fill="{{ json_encode(['room_id' => $a['room_id'], 'date' => $a['date'], 'starts_at' => $a['starts_at'], 'ends_at' => $a['ends_at']]) }}">{{ $a['room'] }}{{ $key === 'other_days' ? '، '.ar_date($a['date'], true) : '' }}، من {{ time12($a['starts_at']) }} إلى {{ time12($a['ends_at']) }}</button>@endforeach</div>@endif
    @endforeach
    @if (! array_filter($suggest))<p>لا توجد بدائل ضمن ساعات الدوام. جرّب مدة أقصر أو مدرساً آخر.</p>@else<p class="mut">بعد الاختيار اضغط «تأكيد الحجز».</p>@endif
</section>
@endif
<form method="post" action="{{ $session ? route('sessions.update', $session) : route('schedule.store') }}" class="card" id="booking">
    @csrf
    @if ($session)@method('PUT')@endif
    <h2>أي حصة؟</h2>
    <div class="fields">
        @include('partials.field', ['field' => 'course_id', 'label' => 'الدورة', 'kind' => 'select', 'options' => ['' => 'اختر الدورة'] + $courseList, 'value' => $val('course_id'), 'attrs' => 'required data-search="اكتب اسم الدورة"'])
        @include('partials.field', ['field' => 'type', 'label' => 'نوع الحصة', 'kind' => 'select', 'options' => \App\Services\Lists::options('types') + ($session ? [$session->type => \App\Services\Lists::name('types', $session->type)] : []), 'value' => $val('type', 'normal')])
    </div>
    <h2>أين ومتى؟</h2>
    <div class="fields">
        @include('partials.field', ['field' => 'room_id', 'label' => 'القاعة', 'kind' => 'select', 'options' => $roomList, 'value' => $val('room_id')])
        @include('partials.field', ['field' => 'date', 'label' => 'اليوم', 'kind' => 'date', 'value' => $val('date', date('Y-m-d')), 'attrs' => 'required'])
        <div class="pair">
            @include('partials.field', ['field' => 'starts_at', 'label' => 'من الساعة', 'kind' => 'clock', 'value' => $val('starts_at', '16:00')])
            @include('partials.field', ['field' => 'ends_at', 'label' => 'إلى الساعة', 'kind' => 'clock', 'value' => $val('ends_at', '17:00')])
        </div>
    </div>
    <details class="more" @if ($session || old('teacher_id') || old('note')) open @endif><summary>مدرس بديل أو ملاحظة (اختياري)</summary><div class="fields">
        @include('partials.field', ['field' => 'teacher_id', 'label' => 'المدرس', 'kind' => 'select', 'options' => ($session ? [] : ['' => 'مدرس الدورة']) + $teacherList, 'value' => $val('teacher_id')])
        @include('partials.field', ['field' => 'note', 'label' => 'ملاحظة', 'value' => $val('note')])
    </div></details>
    @if (! $session)
        <label class="check"><input type="checkbox" name="repeat" value="1" data-toggle="repeat-box" @checked(old('repeat'))> كرّر الحصة كل أسبوع</label>
        <div id="repeat-box" class="box" @if (! old('repeat')) hidden @endif>
            <fieldset><legend>أيام التكرار</legend><div class="row">@foreach (weekdays() as $n => $name)<label class="check"><input type="checkbox" name="days[]" value="{{ $n }}" @checked(in_array((string) $n, old('days', []), true))> {{ $name }}</label>@endforeach</div></fieldset>
            <div class="fields">@include('partials.field', ['field' => 'until', 'label' => 'حتى تاريخ', 'kind' => 'date', 'value' => shift_date(date('Y-m-d'), '+3 month')])</div>
            <label class="check"><input type="checkbox" name="skip" value="1" @checked(old('skip'))> احجز المواعيد المتاحة وتخطَّ المتعارضة</label>
        </div>
    @endif
    <div class="save"><button class="btn main">{{ $session ? 'حفظ التعديل' : 'تأكيد الحجز' }}</button><a class="btn" href="{{ route('schedule', ['date' => $val('date', date('Y-m-d'))]) }}">رجوع</a></div>
</form>
@endif
@endsection
