<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'capacity' => 'integer'];

    public function sessions()
    {
        return $this->hasMany(ClassSession::class);
    }
}
