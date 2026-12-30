@if ($e->balance > 0 && $e->late_days > 0)<small class="late">متأخر {{ days_text($e->late_days) }}، موعدها {{ ar_date($e->next_due) }}</small>
@elseif ($e->balance > 0 && $e->next_due)<small class="mut">{{ $e->next_due === date('Y-m-d') ? 'موعدها اليوم' : 'موعدها '.ar_date($e->next_due) }}</small>@endif
