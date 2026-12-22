<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => Setting::values()]);
    }

    public function update(Request $request): JsonResponse
    {
        if ($unknown = array_diff(array_keys($request->all()), array_keys(config('cpns.settings')))) {
            throw ValidationException::withMessages(array_fill_keys($unknown, 'Pengaturan ini tidak dikenal.'));
        }

        $components = array_keys(config('cpns.settings.readiness_weights'));
        $data = $request->validate([
            'ai_daily_messages' => ['sometimes', 'required', 'integer', 'between:0,500'],
            'ai_daily_generations' => ['sometimes', 'required', 'integer', 'between:0,100'],
            'readiness_cap_below_threshold' => ['sometimes', 'required', 'integer', 'between:0,100'],
            'readiness_weights' => ['sometimes', 'required', 'array:'.implode(',', $components), 'required_array_keys:'.implode(',', $components)],
            'readiness_weights.*' => ['required', 'integer', 'between:0,100'],
        ]);
        if (isset($data['readiness_weights']) && (int) array_sum($data['readiness_weights']) !== 100) {
            throw ValidationException::withMessages(['readiness_weights' => 'Jumlah bobot harus tepat 100.']);
        }

        // Tanpa transaksi: cache dikosongkan saat tiap baris tersimpan, dan harus sudah terlihat permintaan lain.
        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => is_array($value) ? array_map(intval(...), $value) : (int) $value]);
        }

        return $this->show();
    }
}
