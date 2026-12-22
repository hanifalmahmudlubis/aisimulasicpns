<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status,
            'roles' => $this->getRoleNames(),
            'permissions' => $this->getAllPermissions()->pluck('name'),
            'default_passing_grade_id' => $this->default_passing_grade_id,
            'extended_time' => $this->extended_time,
            'show_on_leaderboard' => $this->show_on_leaderboard,
            'created_at' => $this->created_at,
        ];
    }
}
