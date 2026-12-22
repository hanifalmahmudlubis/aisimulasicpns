<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    'ai' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('AI_MODEL', 'claude-opus-5-6'),
    ],

    // Kelonggaran setelah waktu habis untuk latensi jaringan.
    'grace_seconds' => 3,

    'options_per_question' => 5,
    'max_option_weight' => 5,

    // Latihan tidak terikat paket, jadi penilaian subtes biner memakai nilai ini.
    'practice_scoring' => ['correct_score' => 5, 'wrong_score' => 0, 'blank_score' => 0],

    // Nilai bawaan pengaturan admin. Kunci di luar daftar ini ditolak.
    'settings' => [
        'ai_daily_messages' => 30,
        'ai_daily_generations' => 5,
        'readiness_weights' => ['accuracy' => 30, 'mastery' => 30, 'trend' => 15, 'consistency' => 15, 'speed' => 10],
        'readiness_cap_below_threshold' => 60,
    ],
];
