<details class="edit"><summary>دفع للمدرس</summary><form method="post" action="{{ route('payouts.store') }}">@csrf<input type="hidden" name="teacher_id" value="{{ $teacher }}">
    @if ($course)<input type="hidden" name="course_id" value="{{ $course }}">@else<input type="hidden" name="month" value="{{ $month }}">@endif
    <label><span>المبلغ</span><input type="number" step="any" name="amount" value="{{ $amount > 0 ? $amount : '' }}" required></label>
    <label><span>الطريقة</span><select name="method">@foreach (\App\Services\Lists::options('methods') as $k => $m)<option value="{{ $k }}">{{ $m }}</option>@endforeach</select></label>
    <label><span>التاريخ</span><input type="date" name="paid_on" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required></label><label><span>ملاحظة</span><input name="note"></label><button class="btn main">تأكيد الدفع</button></form></details>
