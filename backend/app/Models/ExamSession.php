<?php

namespace App\Models;

use App\Enums\ExamMode;
use App\Enums\FinishReason;
use App\Enums\SessionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * `config` dibekukan saat mulai:
 * {title, shuffle_options, passing_grade: {name, min_total, items: {category_id: min}}|null,
 *  sections: [{category_id, code, name, scoring_method, correct_score, wrong_score, blank_score}]}
 */
class ExamSession extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $attributes = ['status' => 'in_progress', 'focus_losses' => 0];

    protected $casts = [
        'mode' => ExamMode::class,
        'status' => SessionStatus::class,
        'finish_reason' => FinishReason::class,
        'config' => 'array',
        'started_at' => 'datetime',
        'ends_at' => 'datetime',
        'paused_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [SessionStatus::InProgress, SessionStatus::Paused]);
    }

    public function scopeExams(Builder $query): void
    {
        $query->where('mode', '<>', ExamMode::Practice);
    }

    /** Berjalan dan melewati batas waktu. Kelonggaran menampung latensi jaringan. */
    public function isExpired(int $graceSeconds = 0): bool
    {
        return $this->status === SessionStatus::InProgress
            && $this->ends_at !== null
            && now()->greaterThan($this->ends_at->copy()->addSeconds($graceSeconds));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class)->orderBy('position');
    }

    public function result(): HasOne
    {
        return $this->hasOne(ExamResult::class);
    }
}
