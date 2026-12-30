@if ($when && $when['days'] > 0)<small class="late">دفع متأخراً {{ days_text($when['days']) }}</small><small class="mut"> موعدها {{ ar_date($when['due']) }}</small>
@elseif ($when && $when['due'])<small class="good">في موعدها</small>
@elseif ($when)<small class="mut">دفعة مقدمة</small>@endif
