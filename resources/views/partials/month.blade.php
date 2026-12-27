@php $first = $month.'-01'; @endphp
<nav class="row month no-print" aria-label="الشهر">
    <a class="btn" href="?month={{ substr(shift_date($first, '-1 day'), 0, 7) }}">السابق</a>
    <b>{{ month_name($month) }}</b>
    <a class="btn" href="?month={{ substr(shift_date($first, '+1 month'), 0, 7) }}">التالي</a>
</nav>
