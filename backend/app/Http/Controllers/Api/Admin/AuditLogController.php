<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'action' => ['nullable', 'string', 'max:60'],
            'user_id' => ['nullable', 'integer'],
            'per_page' => ['integer', 'between:1,100'],
        ]);

        return AuditLogResource::collection(AuditLog::with('user:id,name')
            // Awalan, jadi "question" mencakup question.updated dan question.deleted.
            ->when($data['action'] ?? null, fn ($query, $action) => $query->whereLike('action', addcslashes($action, '%_\\').'%'))
            ->when($data['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->latest('id')->paginate($data['per_page'] ?? 50));
    }
}
