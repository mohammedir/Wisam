<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['amount' => 'float', 'teacher_share' => 'float'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** الحركات غير الملغاة فقط. */
    public function scopeValid($query)
    {
        return $query->whereNull('voided_at');
    }
}
