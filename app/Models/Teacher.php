<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'monthly_salary' => 'float'];

    public function courses()
    {
        return $this->hasMany(Course::class);
    }
}
