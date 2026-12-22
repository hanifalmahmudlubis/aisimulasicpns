<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

trait DeletesUnused
{
    /** Kunci asing RESTRICT yang memutuskan, jadi pemakaian baru yang masuk bersamaan tetap terjaga. */
    private function deleteUnused(Model $model, string $message): void
    {
        try {
            DB::transaction(fn () => $model->delete());
        } catch (QueryException $e) {
            // 23503 foreign_key_violation; PostgreSQL 18 memakai 23001 restrict_violation.
            throw in_array($e->getCode(), ['23503', '23001'], true) ? new ApiException('in_use', 409, $message) : $e;
        }
    }
}
