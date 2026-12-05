<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'weekly_goal',
        'exam_date',
        'study_days',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'weekly_goal' => 'integer',
            'exam_date' => 'date',
            'study_days' => 'integer',
        ];
    }

    public function answers(): HasMany
    {
        return $this->hasMany(UserAnswer::class);
    }

    public function flashcardProgress(): HasMany
    {
        return $this->hasMany(FlashcardProgress::class);
    }

    public function errorNotebook(): HasMany
    {
        return $this->hasMany(ErrorNotebookEntry::class);
    }

    public function simulationAttempts(): HasMany
    {
        return $this->hasMany(SimulationAttempt::class);
    }

    public function favoriteQuestions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'favorites')->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isPremium(): bool
    {
        return $this->role === Role::Premium || $this->isAdmin();
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role->value, $roles, true);
    }

    public function firstName(): string
    {
        return str($this->name)->before(' ')->toString();
    }
}
