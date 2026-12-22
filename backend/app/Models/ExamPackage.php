<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamPackage extends Model
{
    use Audited, SoftDeletes;

    protected $guarded = [];

    protected $casts = ['shuffle_questions' => 'boolean', 'shuffle_options' => 'boolean', 'is_published' => 'boolean'];

    public function sections(): HasMany
    {
        return $this->hasMany(ExamPackageSection::class)->orderBy('position');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function scopeWithStructure(Builder $query): void
    {
        $query->with(['sections.category', 'sections.rules.subcategory']);
    }
}
