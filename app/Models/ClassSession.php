<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassSession extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['teacher_fee' => 'float'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /** حساب المدرس يرى حصصه فقط. */
    public function scopeVisibleTo($query, User $user)
    {
        return $user->teacher_id && ! $user->is_admin ? $query->where('teacher_id', $user->teacher_id) : $query;
    }

    public function minutes(): int
    {
        return to_minutes($this->ends_at) - to_minutes($this->starts_at);
    }

    /** الطلاب المسجلون في الدورة وقت الحصة. */
    public function roster()
    {
        return Enrollment::with('student')->where('course_id', $this->course_id)->where('joined_on', '<=', $this->date)->get()
            ->filter(fn ($e) => ! $e->left_on || $e->left_on >= $this->date)->map(fn ($e) => $e->student)->sortBy('name')->values();
    }
}
