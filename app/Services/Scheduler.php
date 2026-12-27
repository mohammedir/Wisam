<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Room;
use App\Models\Setting;

/** كشف تعارض القاعات والمدرسين واقتراح البدائل. */
class Scheduler
{
    private const STEP = 30;

    /** تواريخ الحجز: يوم واحد، أو كل الأيام المختارة حتى تاريخ النهاية. */
    public function dates(string $from, ?string $until, array $days): array
    {
        if (! $until) {
            return [$from];
        }
        $dates = [];
        for ($d = $from; $d <= $until && count($dates) < 200; $d = shift_date($d, '+1 day')) {
            if (in_array((int) date('w', strtotime($d)), array_map('intval', $days), true)) {
                $dates[] = $d;
            }
        }

        return $dates;
    }

    /** الحصص التي تتقاطع مع الوقت المطلوب في القاعة نفسها أو لدى المدرس نفسه. */
    public function conflicts(array $dates, string $start, string $end, int $room, int $teacher, ?int $ignore = null)
    {
        return $this->booked($dates, $ignore)
            ->filter(fn ($s) => $s->starts_at < $end && $s->ends_at > $start && ($s->room_id == $room || $s->teacher_id == $teacher))
            ->sortBy(fn ($s) => $s->date.$s->starts_at)->values();
    }

    /** بدائل متاحة في كل التواريخ المطلوبة: وقت آخر، أو قاعة أخرى، أو يوم آخر. */
    public function suggest(array $dates, string $start, string $end, int $room, int $teacher, int $course, ?int $ignore = null): array
    {
        $booked = $this->booked($dates, $ignore);
        $length = to_minutes($end) - to_minutes($start);
        $wanted = to_minutes($start);
        $open = to_minutes(Setting::get('opens_at', '08:00'));
        $close = to_minutes(Setting::get('closes_at', '22:00'));
        $students = Enrollment::where('course_id', $course)->whereNull('left_on')->count();
        $rooms = Room::where('active', true)->orderBy('name')->get();
        $now = in_array(date('Y-m-d'), $dates, true) ? to_minutes(date('H:i')) : -1;

        $free = fn ($sessions, int $r, int $s) => ! $sessions->contains(
            fn ($b) => to_minutes($b->starts_at) < $s + $length && to_minutes($b->ends_at) > $s && ($b->room_id == $r || $b->teacher_id == $teacher)
        );
        $slots = [];
        for ($s = $open; $s + $length <= $close; $s += self::STEP) {
            if ($s !== $wanted && $s > $now) {
                $slots[] = $s;
            }
        }
        usort($slots, fn ($a, $b) => abs($a - $wanted) <=> abs($b - $wanted) ?: $a <=> $b);

        $make = fn ($r, int $s, string $date) => [
            'room_id' => $r->id, 'room' => $r->name, 'date' => $date, 'starts_at' => to_time($s), 'ends_at' => to_time($s + $length),
        ];
        $current = $rooms->firstWhere('id', $room) ?? Room::find($room);
        $others = $rooms->filter(fn ($r) => $r->id != $room && (! $r->capacity || $r->capacity >= $students));
        $result = ['same_room' => [], 'other_rooms' => [], 'other_days' => []];

        foreach ($slots as $s) {
            if (count($result['same_room']) < 4 && $free($booked, $room, $s)) {
                $result['same_room'][] = $make($current, $s, $dates[0]);
            }
        }
        foreach ($others as $r) {
            // الوقت المطلوب أولاً، ثم أقرب وقت متاح في القاعة
            foreach ([$wanted, ...$slots] as $s) {
                if ($free($booked, $r->id, $s)) {
                    $result['other_rooms'][] = $make($r, $s, $dates[0]);
                    break;
                }
            }
        }
        usort($result['other_rooms'], fn ($a, $b) => abs(to_minutes($a['starts_at']) - $wanted) <=> abs(to_minutes($b['starts_at']) - $wanted));
        $result['other_rooms'] = array_slice($result['other_rooms'], 0, 4);

        if (count($dates) === 1) {
            $next = array_map(fn ($i) => shift_date($dates[0], "+$i day"), range(1, 14));
            $later = $this->booked($next, $ignore)->groupBy('date');
            foreach ($next as $date) {
                if (count($result['other_days']) < 3 && $free($later->get($date) ?? collect(), $room, $wanted)) {
                    $result['other_days'][] = $make($current, $wanted, $date);
                }
            }
        }

        return $result;
    }

    private function booked(array $dates, ?int $ignore)
    {
        return ClassSession::with(['course', 'room', 'teacher'])->whereIn('date', $dates)->where('status', '!=', 'cancelled')->get()
            ->filter(fn ($s) => $s->id !== $ignore)->values();
    }
}
