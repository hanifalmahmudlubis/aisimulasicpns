<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Notifications\QueuedResetPassword;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Audited, HasFactory, HasRoles, Notifiable;

    public const ROLES = ['peserta', 'editor', 'peninjau', 'admin'];

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['status' => 'active', 'extended_time' => false, 'show_on_leaderboard' => false];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'extended_time' => 'boolean',
            'show_on_leaderboard' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(['editor', 'peninjau', 'admin']);
    }

    /** "Siti Rahma Putri" menjadi "Siti R." untuk papan peringkat. */
    public static function shortName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));

        return $parts[0].(isset($parts[1]) ? ' '.mb_substr($parts[1], 0, 1).'.' : '');
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new QueuedResetPassword($token));
    }

    public function examSessions(): HasMany
    {
        return $this->hasMany(ExamSession::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function studyPlans(): HasMany
    {
        return $this->hasMany(StudyPlan::class);
    }

    public function defaultPassingGrade(): BelongsTo
    {
        return $this->belongsTo(PassingGrade::class);
    }
}
