<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password', 'is_admin', 'active', 'permissions', 'teacher_id'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'is_admin' => 'boolean', 'active' => 'boolean', 'permissions' => 'array'];

    /** تغيير كلمة المرور يُخرج كل الأجهزة التي بقي الحساب مفتوحاً عليها. */
    public function changePassword(string $password): void
    {
        $this->password = $password;
        $this->remember_token = Str::random(60);
        $this->save();
    }

    /** بصمة تتغير مع كلمة المرور، فتنتهي الجلسات القديمة. */
    public function deviceKey(): string
    {
        return substr(hash('sha256', (string) $this->password), 0, 20);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
