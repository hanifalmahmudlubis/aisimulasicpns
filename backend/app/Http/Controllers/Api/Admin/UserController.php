<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const STATUSES = ['active', 'suspended'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'per_page' => ['integer', 'between:1,100'],
        ]);

        return UserResource::collection(User::with(['roles.permissions', 'permissions'])
            ->when($data['search'] ?? null, function ($query, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->whereLike('name', $like)->orWhereLike('email', $like));
            })
            ->when($data['role'] ?? null, fn ($query, $role) => $query->role($role))
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')->paginate($data['per_page'] ?? 20));
    }

    public function update(Request $request, User $user): UserResource
    {
        if ($user->is($request->user())) {
            throw new ApiException('invalid_transition', 409, 'Anda tidak bisa mengubah akun sendiri.');
        }
        $data = $request->validate([
            'role' => ['sometimes', 'required', Rule::in(User::ROLES)],
            'status' => ['sometimes', 'required', Rule::in(self::STATUSES)],
        ]);

        DB::transaction(function () use ($user, $data) {
            // Dikunci dulu, baru dihitung: dua admin yang saling menurunkan tidak boleh sama-sama lolos.
            User::role('admin')->orderBy('id')->lockForUpdate()->get('id');
            $stepsDown = ($data['role'] ?? 'admin') !== 'admin' || ($data['status'] ?? 'active') !== 'active';

            if ($stepsDown && $user->hasRole('admin') && ! User::role('admin')->where('status', 'active')->whereKeyNot($user->id)->exists()) {
                throw new ApiException('invalid_transition', 409, 'Harus ada minimal satu admin aktif.');
            }

            $before = $user->getRoleNames()->all();
            if (isset($data['role']) && $before !== [$data['role']]) {
                $user->syncRoles($data['role']);
                AuditLog::record('user.role', $user, ['role' => ['from' => implode(', ', $before), 'to' => $data['role']]]);
            }
            $user->update(Arr::only($data, 'status'));
        });

        return new UserResource($user);
    }
}
