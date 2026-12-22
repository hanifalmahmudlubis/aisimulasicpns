<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Support\Arr;

/** Mencatat perubahan yang dilakukan pengelola. Seeder, antrean, dan peserta tidak ikut tercatat. */
trait Audited
{
    protected static function bootAudited(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function (self $model) use ($event) {
                $changes = $event === 'deleted' ? null
                    : collect($event === 'created' ? $model->getAttributes() : $model->getChanges())
                        ->except(['id', 'created_at', 'updated_at', 'content_hash', ...$model->getHidden()])
                        ->map(fn ($new, $key) => ['from' => Arr::get($model->getPrevious(), $key), 'to' => $new])->all();

                if (auth()->user()?->isStaff() && $changes !== []) {
                    AuditLog::record(str(class_basename($model))->snake()->append('.', $event), $model, $changes);
                }
            });
        }
    }
}
