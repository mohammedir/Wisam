<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password', 'is_admin', 'active', 'permissions', 'teacher_id'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'is_admin' => 'boolean', 'active' => 'boolean', 'permissions' => 'array'];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
