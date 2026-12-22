<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyPlan extends Model
{
    protected $guarded = [];

    protected $casts = ['exam_date' => 'date:Y-m-d', 'study_days' => 'array', 'is_active' => 'boolean'];

    public function items(): HasMany
    {
        return $this->hasMany(StudyPlanItem::class)->orderBy('date')->orderBy('id');
    }
}
