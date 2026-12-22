<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function update(Request $request): UserResource
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            // Email dipakai untuk mengatur ulang sandi, jadi mengubahnya harus membuktikan pemilik akun.
            'current_password' => [Rule::requiredIf(fn () => $request->filled('email') && $request->input('email') !== $user->email), 'current_password'],
            'default_passing_grade_id' => ['sometimes', 'nullable', 'integer', 'exists:passing_grades,id'],
            'extended_time' => ['sometimes', 'boolean'],
            'show_on_leaderboard' => ['sometimes', 'boolean'],
        ]);
        $user->update(Arr::except($data, 'current_password'));

        return new UserResource($user);
    }

    public function password(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return response()->noContent();
    }

    public function notifications(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->notifications()->limit(20)->get()->map(fn ($n) => [
            'id' => $n->id, ...$n->data, 'read_at' => $n->read_at, 'created_at' => $n->created_at,
        ])]);
    }

    public function readNotifications(Request $request): Response
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->noContent();
    }
}
