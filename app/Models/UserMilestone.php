<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserMilestone extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'milestone', 'achieved_at', 'celebrated_at'];

    protected function casts(): array
    {
        return ['achieved_at' => 'datetime', 'celebrated_at' => 'datetime'];
    }
}
