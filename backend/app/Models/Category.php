<?php

namespace App\Models;

use App\Enums\ScoringMethod;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use Audited;

    protected $guarded = [];

    protected $casts = ['scoring_method' => ScoringMethod::class, 'mastery_target' => 'float'];

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    public function subcategories(): HasMany
    {
        return $this->hasMany(Subcategory::class)->orderBy('position');
    }
}
