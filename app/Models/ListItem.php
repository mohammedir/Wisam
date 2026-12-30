<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'needs_account' => 'boolean'];
}
