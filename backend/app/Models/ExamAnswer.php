<?php

namespace App\Models;

use App\Enums\ScoringMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAnswer extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['option_order' => 'array', 'is_flagged' => 'boolean', 'answered_at' => 'datetime'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    /** Soal yang sudah dihapus tetap harus tampil di riwayat. */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class)->withTrashed();
    }

    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'question_option_id');
    }

    /** `partial` hanya untuk subtes berbobot: nilainya bukan tertinggi, bukan pula terendah. */
    public function outcome(ScoringMethod $method): string
    {
        $weight = $this->selectedOption?->weight;
        $weighted = $method === ScoringMethod::Weighted;

        return match (true) {
            $weight === null => 'blank',
            $weight >= ($weighted ? config('cpns.max_option_weight') : 1) => 'correct',
            $weighted && $weight > 1 => 'partial',
            default => 'wrong',
        };
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class)->orderBy('id');
    }
}
