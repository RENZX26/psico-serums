<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardRedemption extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'reward_id', 'redeemed_at', 'fulfilled_at'];

    protected function casts(): array
    {
        return ['redeemed_at' => 'datetime', 'fulfilled_at' => 'datetime'];
    }

    public function reward(): BelongsTo
    {
        return $this->belongsTo(Reward::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
