@extends('layout')
@section('title', 'الرسائل')
@section('content')
@php
    $v = fn ($k) => $f[$k] ?? '';
    $shown = ['course', 'owing', 'age_from', 'age_to', 'address', 'gender'];
    $more = array_intersect_key($f, array_flip(['age_from', 'age_to', 'address', 'gender']));
@endphp
<h1>رسائل الطلاب</h1>
@if (! $dial)
@can('settings.manage')
<form method="post" action="{{ route('messages.dial') }}" class="card narrow">@csrf @method('PUT')
    <h2>أرقام الطلاب من أي دولة؟</h2><p>نحتاج مفتاح الدولة مرة واحدة حتى تصل الرسائل إلى الأرقام الصحيحة. مثال: الرقم 0501234567 في السعودية يصبح <bdi dir="ltr">+966501234567</bdi>.</p>
    @include('partials.field', ['field' => 'dial', 'label' => 'الدولة', 'kind' => 'select', 'options' => ['' => 'اختر الدولة'] + config('center.dials'), 'value' => $guess, 'attrs' => 'required'])
    <button class="btn main">حفظ والمتابعة</button></form>
@else
<p class="blank">يجب أن يحدد مدير النظام مفتاح الدولة من «الإعدادات» قبل إرسال الرسائل.</p>
@endcan
@else
<div id="compose">
<p class="msg" id="resume" hidden><span></span> <button type="button" class="btn small main" data-go>متابعة الإرسال</button> <button type="button" class="btn small" data-drop>إلغاؤه</button></p>
<h2 class="step">لمن الرسالة؟</h2>
@if ($only)
<p class="result"><b>طالب واحد</b> <a href="{{ route('messages') }}">اختيار غيره</a></p>
@elseif ($picked)
<p class="result"><b>الطلاب الذين حددتهم</b> <a href="{{ route('students') }}">رجوع إلى الطلاب</a></p>
@else
<form action="{{ route('messages') }}" class="card" id="who">
    @foreach (array_diff_key($f, array_flip($shown)) as $k => $value)<input type="hidden" name="{{ $k }}" value="{{ $value }}">@endforeach
    @if (request('promo'))<input type="hidden" name="promo" value="{{ (int) request('promo') }}">@endif
    <div class="fields">
        <label><span>الدورة</span><select name="course"><option value="">كل الطلاب</option>@foreach ($courses as $c)<option value="{{ $c->id }}" @selected($v('course') === $c->id)>طلاب {{ $c->name }}</option>@endforeach</select></label>
        @can('payments.view')<fieldset class="choice"><legend>الرسوم</legend><label><input type="radio" name="owing" value="" @checked(! $v('owing'))><span>الجميع</span></label><label><input type="radio" name="owing" value="1" @checked($v('owing'))><span>من عليهم رسوم</span></label></fieldset>@endcan
    </div>
    <details class="more" @if ($more) open @endif><summary>حسب العمر أو السكن أو الجنس</summary><div class="fields">
        <div class="pair"><label><span>العمر من</span><input type="number" name="age_from" value="{{ $v('age_from') }}" min="1" max="99" inputmode="numeric"></label><label><span>إلى</span><input type="number" name="age_to" value="{{ $v('age_to') }}" min="1" max="99" inputmode="numeric"></label></div>
        <label><span>مكان السكن</span><input name="address" value="{{ $v('address') }}" list="areas"></label>
        <label><span>الجنس</span><select name="gender"><option value="">الكل</option>@foreach (config('center.genders') as $k => $name)<option value="{{ $k }}" @selected($v('gender') === $k)>{{ $name }}</option>@endforeach</select></label></div>
        <datalist id="areas">@foreach (\App\Services\Lists::keys('areas') as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
        <p class="mut">من لا يوجد تاريخ ميلاد أو سكن في بياناته لا يظهر عند البحث به.</p><button class="btn">عرض الطلاب</button></details>
</form>
@if ($tags)<div class="result">@foreach ($tags as $tag)<em>{{ $tag }}</em>@endforeach<a href="{{ route('messages') }}">مسح</a></div>@endif
@endif
<details class="more" id="names"><summary><span></span></summary><div class="row"><button type="button" class="btn small" data-every="1">تحديد الكل</button><button type="button" class="btn small" data-every="0">إلغاء الكل</button></div><div class="people"></div></details>
<details class="more warn" id="left" hidden><summary><span></span></summary><ul></ul></details>

<h2 class="step">ما الرسالة؟</h2>
<div class="card">
    <fieldset class="choice" id="kinds"><legend>نوع الرسالة</legend>
        <label data-money><input type="radio" name="kind" value="fees"><span>تذكير بالرسوم</span></label><label><input type="radio" name="kind" value="general"><span>رسالة عامة</span></label><label data-offer><input type="radio" name="kind" value="promo"><span>إعلان عن دورة</span></label></fieldset>
    <label id="offer" hidden><span>الدورة المعلن عنها</span><select><option value="">اختر الدورة</option></select><small class="mut">لا تصل الرسالة إلى المسجلين في هذه الدورة.</small></label>
    <div class="fields">
        <fieldset class="choice"><legend>إلى رقم</legend><label><input type="radio" name="to" value="student" checked><span>الطالب</span></label><label><input type="radio" name="to" value="guardian"><span>ولي الأمر</span></label></fieldset>
        <fieldset class="choice" id="named"><legend>اسم الشخص</legend><label><input type="radio" name="named" value="1" checked><span>باسمه</span></label><label><input type="radio" name="named" value="0"><span>من غير اسم</span></label></fieldset></div>
    <label><span>نص الرسالة</span><textarea id="text" rows="7" maxlength="1500"></textarea></label>
    <div class="row" id="chips"><span class="mut">أضف إلى النص:</span></div>
    <div><p class="mut" id="for"></p><p class="bubble" id="preview"></p></div>
</div>

<h2 class="step">كيف نرسلها؟</h2>
<div class="card">
    <fieldset class="choice" id="ways"><legend class="only-read">طريقة الإرسال</legend><label><input type="radio" name="way" value="whatsapp" checked><span>واتساب</span></label><label><input type="radio" name="way" value="sms"><span>رسالة من شريحة الجوال</span></label></fieldset>
    <p class="mut" id="way-note"></p>
    <p class="bad" id="stop" role="alert"></p>
    <div class="save"><button type="button" class="btn main" id="start"></button></div>
    <p class="mut">تُفتح الرسالة جاهزة لكل شخص، وتضغط أنت زر الإرسال. مفتاح الدولة للأرقام المحلية <bdi dir="ltr">+{{ $dial }}</bdi> ({{ config('center.dials')[$dial] }}).</p>
</div>
</div>
<section id="sender" class="sender" hidden aria-live="polite">
    <div class="head"><b id="count"></b><button type="button" class="btn small" id="pause">إيقاف مؤقت</button></div>
    <div class="meter"><u></u></div>
    <p id="last" class="msg ok" hidden><span></span> <button type="button" class="btn small">لم تُرسل، أعدها</button></p>
    <div id="now"><h2></h2><p class="mut" dir="ltr"></p><p class="bubble"></p>
        <a class="btn main big-btn" id="open"></a>
        <div class="row"><button type="button" class="btn" id="skip">تخطي هذا الشخص</button><a class="btn" id="other"></a></div>
        <p class="mut" id="tip"></p></div>
    <div id="end" hidden><h2>انتهيت من القائمة</h2><p></p><div class="row"><button type="button" class="btn" id="again">العودة إلى من تخطيتهم</button><button type="button" class="btn main" id="finish">تم</button></div></div>
</section>
<script type="application/json" id="data">{!! json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@endsection
@section('scripts')
<script src="{{ asset('messages.js') }}?v=8"></script>
@endsection
