<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** «Necesito ánimos» de ella y la respuesta de él. */
class CheerMessage extends Model
{
    protected $fillable = ['user_id', 'message', 'reply', 'replied_at', 'reply_seen_at'];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime', 'reply_seen_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
