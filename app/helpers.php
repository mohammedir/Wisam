<?php

use App\Models\Setting;

if (! function_exists('money')) {
    function money($amount, bool $symbol = true): string
    {
        [, $sign, $decimals] = config('center.currencies')[Setting::get('currency', 'SAR')];
        $text = number_format((float) $amount, $decimals);
        if (str_contains($text, '.')) {
            $text = rtrim(rtrim($text, '0'), '.');
        }

        // محارف عزل الاتجاه تُبقي السالب في مكانه داخل النص العربي
        return $symbol ? "\u{2066}{$text}\u{2069} {$sign}" : $text;
    }

    function month_name(string $month): string
    {
        $names = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

        return $names[(int) substr($month, 5, 2) - 1].' '.substr($month, 0, 4);
    }

    function weekdays(): array
    {
        return [6 => 'السبت', 0 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة'];
    }

    function day_name(string $date): string
    {
        return weekdays()[(int) date('w', strtotime($date))];
    }

    function ar_date(?string $date, bool $day = false): string
    {
        if (! $date) {
            return '—';
        }
        $text = (int) substr($date, 8, 2).' '.month_name($date);

        return $day ? day_name($date).' '.$text : $text;
    }

    function to_minutes(string $time): int
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
    }

    function to_time(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** الوقت بنظام 12 ساعة: 4:30 م */
    function time12(string $time): string
    {
        $h = (int) substr($time, 0, 2);

        return ($h % 12 ?: 12).':'.substr($time, 3, 2).($h < 12 ? ' ص' : ' م');
    }

    /** خيارات الوقت كل ربع ساعة، مع إبقاء القيمة الحالية إن كانت مختلفة. */
    function time_options(?string $current = null): array
    {
        $times = [];
        for ($m = 6 * 60; $m < 24 * 60; $m += 15) {
            $times[to_time($m)] = time12(to_time($m));
        }
        if ($current && preg_match('/^\d\d:\d\d$/', $current) && ! isset($times[$current])) {
            $times[$current] = time12($current);
            ksort($times);
        }

        return $times;
    }

    /** عدد الأيام بصيغة عربية سليمة: يوم واحد، يومان، 5 أيام، 12 يوماً */
    function days_text(int $n): string
    {
        return match (true) {
            $n === 1 => 'يوم واحد', $n === 2 => 'يومين', $n % 100 >= 3 && $n % 100 <= 10 => $n.' أيام', default => $n.' يوماً',
        };
    }

    function age(?string $birth): ?int
    {
        return $birth ? (int) date_diff(date_create($birth), date_create('today'))->y : null;
    }

    /** أيقونة خطية بسيطة بلون النص. */
    function icon(string $name): string
    {
        $paths = [
            'home' => 'M3 11l9-8 9 8M5 9v12h14V9M10 21v-6h4v6',
            'schedule' => 'M4 5h16v16H4zM4 10h16M8 3v4M16 3v4M8 14h3M8 17h6',
            'students' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c0-4 3.5-6 8-6s8 2 8 6',
            'payments' => 'M3 6h18v12H3zM12 15a3 3 0 100-6 3 3 0 000 6zM6 9v0M18 15v0',
            'courses' => 'M12 6c-2-2-5-2-9-2v14c4 0 7 0 9 2 2-2 5-2 9-2V4c-4 0-7 0-9 2zM12 6v14',
            'rooms' => 'M5 21V3h14v18M3 21h18M9 21v-7h6v7M9 7h0M15 7h0',
            'teachers' => 'M3 4h18v11H3zM8 21l4-6 4 6M7 8h6M7 11h4',
            'payouts' => 'M3 7h18v13H3zM3 7l13-4v4M16 13h5v3h-5z',
            'expenses' => 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6',
            'reports' => 'M4 21V11M10 21V4M16 21v-7M21 21H3',
            'users' => 'M9 11a4 4 0 100-8 4 4 0 000 8zM2 21c0-4 3-6 7-6s7 2 7 6M17 11l2 2 3-4',
            'settings' => 'M4 7h10M18 7h2M4 17h2M10 17h10M16 9a2 2 0 100-4 2 2 0 000 4zM8 19a2 2 0 100-4 2 2 0 000 4z',
            'help' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM9.5 9.5a2.5 2.5 0 115 0c0 2-2.5 2-2.5 4M12 17v0',
            'attendance' => 'M4 4h16v16H4zM8 12l3 3 5-6',
            'add' => 'M12 5v14M5 12h14',
            'search' => 'M10.5 17a6.5 6.5 0 100-13 6.5 6.5 0 000 13zM15.5 15.5L21 21',
            'download' => 'M12 4v11M7 11l5 5 5-5M4 20h16',
            'lists' => 'M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01',
            'messages' => 'M4 5h16v11H10l-5 4v-4H4zM8 9h8M8 12h5',
            'more' => 'M4 7h16M4 12h16M4 17h16',
        ];

        return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="'.($paths[$name] ?? '').'"/></svg>';
    }

    /** يضيف أياماً أو أشهراً إلى تاريخ نصي. */
    function shift_date(string $date, string $by): string
    {
        return date('Y-m-d', strtotime($date.' '.$by));
    }
}
