<?php

namespace App\Models;

use App\Enums\JobStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionImport extends Model
{
    protected $guarded = [];

    protected $casts = ['status' => JobStatus::class, 'errors' => 'array'];

    protected $attributes = ['status' => 'pending', 'total_rows' => 0, 'imported_rows' => 0, 'errors' => '[]'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
