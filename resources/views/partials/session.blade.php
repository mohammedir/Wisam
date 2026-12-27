@php
    $url = auth()->user()->can('attendance.manage') ? route('sessions.show', $s) : (auth()->user()->can('schedule.manage') ? route('sessions.edit', $s) : null);
    $tag = ['done' => 'سُجّل الحضور', 'cancelled' => 'ملغاة'][$s->status] ?? ($s->date <= date('Y-m-d') ? 'سجّل الحضور' : 'محجوزة');
@endphp
<a class="ses {{ $s->status }}" @if ($url) href="{{ $url }}" @endif>
    <time>{{ time12($s->starts_at) }}</time>
    <span><b>{{ $s->course->name }}</b><small>{{ $s->room->name }} · {{ $s->teacher->name }} · حتى {{ time12($s->ends_at) }}</small></span>
    <em>{{ $tag }}</em>
</a>
