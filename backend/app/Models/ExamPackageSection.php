<?php

namespace App\Models;

use App\Enums\ScoringMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamPackageSection extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(ExamPackageRule::class)->orderBy('id');
    }

    public function questionCount(): int
    {
        return $this->rules->sum('question_count');
    }

    public function maxScore(): int
    {
        return $this->questionCount() * ($this->category->scoring_method === ScoringMethod::Weighted
            ? config('cpns.max_option_weight')
            : $this->correct_score);
    }
}
