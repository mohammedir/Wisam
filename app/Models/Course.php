<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'charge_absent' => 'boolean', 'price' => 'float', 'teacher_pay_value' => 'float', 'package_size' => 'integer'];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function sessions()
    {
        return $this->hasMany(ClassSession::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
