<?php

namespace App\Models;

use App\Enums\ExamMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamResult extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'mode' => ExamMode::class,
        'passed' => 'boolean',
        'insight_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function scopeExams(Builder $query): void
    {
        $query->where('mode', '<>', ExamMode::Practice);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ExamResultSection::class)->orderBy('id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
