<?php

namespace App\Services;

use App\Models\Enrollment;

/** مواعيد استحقاق الرسوم، وتوزيع الدفعات عليها من الأقدم إلى الأحدث، وأيام التأخير. */
class Installments
{
    /**
     * @param string[] $dates تواريخ الحصص المحتسبة على الطالب بالترتيب
     * @return array{0: string, 1: float}[] كل استحقاق: تاريخه ومبلغه
     */
    public function charges(Enrollment $e, array $dates, int $months): array
    {
        $first = $e->due_on ?: $e->joined_on;
        $rows = $e->adjustment > 0 ? [[$first, $e->adjustment]] : [];
        switch ($e->course->billing) {
            case 'monthly':
                for ($i = 0; $i < $months; $i++) {
                    $rows[] = [$this->addMonths($first, $i), $e->price];
                }
                break;
            case 'session':
                foreach ($dates as $date) {
                    $rows[] = [max($date, $first), $e->price];
                }
                break;
            case 'package':
                // الباقة الأولى عند الموعد الأول، وكل باقة جديدة يوم أول حصة منها
                $size = max(1, (int) $e->course->package_size);
                $rows[] = [$first, $e->price];
                for ($i = $size; $i < count($dates); $i += $size) {
                    $rows[] = [max($dates[$i], $first), $e->price];
                }
                break;
            default:
                $rows[] = [$first, $e->price];
        }
        usort($rows, fn ($a, $b) => $a[0] <=> $b[0]);

        return $rows;
    }

    /**
     * @param iterable $payments دفعات غير ملغاة
     * @return array{open: array, late: array} الاستحقاقات غير المسددة، وموعد كل دفعة وأيام تأخرها
     */
    public function settle(array $charges, float $discount, iterable $payments): array
    {
        $take = function (float $amount) use (&$charges) {
            while ($amount > 0.0005 && $charges) {
                $part = min($amount, $charges[0][1]);
                $amount -= $part;
                $charges[0][1] = round($charges[0][1] - $part, 3);
                if ($charges[0][1] < 0.0005) {
                    array_shift($charges);
                }
            }
        };
        $charges = array_values(array_filter($charges, fn ($c) => $c[1] > 0));
        $take($discount);
        $sorted = [...$payments];
        usort($sorted, fn ($a, $b) => [$a->paid_on, $a->id] <=> [$b->paid_on, $b->id]);
        $late = [];
        foreach ($sorted as $p) {
            $due = $charges[0][0] ?? null;
            $late[$p->id] = ['due' => $due, 'days' => $due ? max(0, $this->days($due, $p->paid_on)) : 0];
            $take($p->amount);
        }

        return ['open' => $charges, 'late' => $late];
    }

    public function days(string $from, string $to): int
    {
        return (int) round((strtotime($to.' UTC') - strtotime($from.' UTC')) / 86400);
    }

    public function addMonths(string $date, int $n): string
    {
        $month = (int) substr($date, 0, 4) * 12 + (int) substr($date, 5, 2) - 1 + $n;
        $first = sprintf('%04d-%02d-', intdiv($month, 12), $month % 12 + 1);

        return $first.sprintf('%02d', min((int) substr($date, 8, 2), (int) date('t', strtotime($first.'01'))));
    }
}
