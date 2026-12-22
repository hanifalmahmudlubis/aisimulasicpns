<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\JobStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiGeneration extends Model
{
    /** Soal privat untuk latihan peminta. */
    public const PRACTICE = 'practice';

    /** Soal untuk bank bersama, menunggu tinjauan. */
    public const BANK = 'bank';

    protected $guarded = [];

    protected $casts = ['difficulty' => Difficulty::class, 'status' => JobStatus::class];

    protected $attributes = ['status' => 'pending', 'created_count' => 0];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function sourceQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
