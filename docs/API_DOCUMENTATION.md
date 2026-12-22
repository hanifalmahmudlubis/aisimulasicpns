# Dokumentasi API

Basis `/api/v1`, JSON. Spesifikasi OpenAPI dibuat otomatis dari kode: UI di `/docs/api`, berkas di `/docs/api.json` (lingkungan lokal).

## Konvensi

**Autentikasi.** Cookie sesi Sanctum. Klien memanggil `GET /sanctum/csrf-cookie`, lalu mengirim header `X-XSRF-TOKEN` pada permintaan yang mengubah data.

**Sukses.** `{"data": …}`. Daftar berhalaman ditambah `meta` (`current_page`, `last_page`, `per_page`, `total`). Parameter: `page`, `per_page` (maks 100).

**Gagal.** `{"message": "…", "code": "…", "errors": {…}}`. `errors` hanya pada 422.

| Status | Arti |
|---|---|
| 401 | Belum masuk |
| 403 | Tidak berhak, sesi belum selesai (`session_not_finished`), atau akun ditangguhkan (`account_suspended`) |
| 404 | Tidak ditemukan |
| 409 | Bertabrakan dengan keadaan sekarang: `session_finished`, `session_paused`, `answer_locked`, `invalid_transition`, `in_use`, `not_enough_questions`, `questions_changed` (bank soal berubah saat ujian disiapkan; coba lagi), `content_changed` (isi soal berubah setelah peninjau membukanya) |
| 422 | Validasi gagal |
| 423 | `exam_in_progress`: terkunci karena ada ujian aktif |
| 429 | Terlalu sering. `too_many_attempts` salah kata sandi, `ai_quota` batas harian AI, `ai_busy` permintaan AI sebelumnya belum selesai |
| 503 | `ai_unavailable` |

Waktu memakai ISO 8601 dengan zona. Enum dikirim sebagai string bahasa Inggris; terjemahannya urusan antarmuka.

## Akun

| Metode | Jalur | Isi / keterangan |
|---|---|---|
| POST | `/auth/register` | name, email, password, password_confirmation → `User` |
| POST | `/auth/login` | email, password, remember → `User` |
| POST | `/auth/logout` | 204 |
| POST | `/auth/forgot-password` | email. Respons sama baik email terdaftar atau tidak |
| POST | `/auth/reset-password` | token, email, password, password_confirmation |
| GET | `/me` | `User` |
| PATCH | `/me` | name, email, default_passing_grade_id, extended_time, show_on_leaderboard. Mengganti email wajib menyertakan `current_password` |
| PUT | `/me/password` | current_password, password, password_confirmation |
| GET | `/notifications` | `[{id, title, body, url, read_at, created_at}]` |
| POST | `/notifications/read` | Tandai semua terbaca |

`User`: `{id, name, email, status, roles[], permissions[], default_passing_grade_id, extended_time, show_on_leaderboard, created_at}`

## Katalog

| Metode | Jalur | Respons |
|---|---|---|
| GET | `/exam-packages` | `[Package]` yang terbit |
| GET | `/exam-packages/{slug}` | `Package` |
| GET | `/taxonomy` | `[{id, code, name, scoring_method, mastery_target, subcategories: [{id, code, name, group_name, description, requires_image, is_current, question_count, questions_by_year: {"2026": 9}}]}]`. Soal tanpa tahun hanya masuk `question_count` |
| GET | `/passing-grades` | `[{id, name, description, min_total, is_default, items: [{category_id, category_code, min_score}]}]` |
| GET | `/leaderboard?package={slug}` | `[{rank, name, is_me, total_score, sections: {TWK, TIU, TKP}, finished_at}]`. Simulasi yang pernah dijeda tidak ikut peringkat |

`Package`: `{id, name, slug, pattern_year, description, duration_minutes, extended_duration_minutes, question_count, max_score, is_published, sections: [{category_id, category_code, category_name, question_count, max_score, correct_score, wrong_score, blank_score, rules: [{subcategory_id, subcategory_name, question_count}]}], my_best_score, my_attempts}`

## Sesi ujian

| Metode | Jalur | Keterangan |
|---|---|---|
| POST | `/exam-sessions` | `{mode: tryout\|pressure, package: slug, passing_grade_id?}` → `Attempt`. Bila masih ada simulasi aktif, sesi itu yang dikembalikan (200) |
| POST | `/practice-sessions` | `{subcategory_ids[], count (5–50), difficulty?, pattern_year?}` atau `{ai_generation_id}` → `Attempt` |
| GET | `/exam-sessions` | Riwayat `[{id, mode, status, title, started_at, finished_at, total_score, max_score, passed}]`. Saring: `mode` |
| GET | `/exam-sessions/active` | Simulasi aktif (baris riwayat) atau `null` |
| GET | `/exam-sessions/{id}` | `Attempt`, **tanpa kunci** |
| PUT | `/exam-sessions/{id}/answers/{position}` | Simpan otomatis |
| POST | `/exam-sessions/{id}/pause`, `/resume` | Hanya mode `tryout` → `Attempt` |
| POST | `/exam-sessions/{id}/focus-loss` | Mode `pressure`, 204 |
| POST | `/exam-sessions/{id}/submit` | Aman diulang → `Result` |
| GET | `/exam-sessions/{id}/result` | `Result` |
| GET | `/exam-sessions/{id}/review` | `[ReviewItem]`. Terkunci (423) saat ada ujian aktif |

`Attempt`:
```json
{
  "id": "0197…", "mode": "tryout", "status": "in_progress", "title": "Simulasi SKD 01",
  "started_at": "…", "ends_at": "…", "server_time": "…", "remaining_seconds": 5980,
  "questions": [{
    "position": 1,
    "category": {"code": "TWK", "name": "Tes Wawasan Kebangsaan"},
    "subcategory": {"id": 1, "name": "Nasionalisme"},
    "content": "…", "image_url": null, "is_ai": false,
    "options": [{"id": 5121, "content": "…", "image_url": null}],
    "selected_option_id": null, "is_flagged": false, "revision": 0,
    "feedback": null
  }]
}
```
`questions` kosong saat `paused`, agar jeda tidak dipakai untuk membaca soal.

**Simpan jawaban**
```http
PUT /api/v1/exam-sessions/0197…/answers/43
{ "option_id": 5121, "is_flagged": false, "revision": 7, "seconds_spent": 38 }
```
```json
{ "data": { "position": 43, "selected_option_id": 5121, "is_flagged": false, "revision": 7, "feedback": null } }
```
`seconds_spent` adalah tambahan waktu sejak kiriman sebelumnya. `feedback` hanya terisi pada mode latihan setelah opsi dipilih: `{weights: {"5121": 1}, explanation}`. Setelah itu jawaban terkunci.

`Result`: `{session_id, mode, title, total_score, max_score, passed, min_total, passing_grade_name, correct_count, wrong_count, blank_count, duration_seconds, finish_reason, focus_losses, finished_at, sections: [{category_code, category_name, scoring_method, score, max_score, min_score, passed, correct_count, wrong_count, blank_count}], map: [{position, category_code, outcome}], subcategories: [{subcategory_id, name, category_code, score, max_score, question_count}], insight, insight_at}`

`outcome`: `correct`, `partial` (TKP bobot 2–4), `wrong`, `blank`.

`ReviewItem`: isi soal pada `Attempt` tanpa `feedback`, ditambah `{answer_id, options[].weight, explanation, source, score, outcome, seconds_spent, difficulty, can_generate_similar}`

## Analitik dan rencana belajar

| Metode | Jalur | Respons |
|---|---|---|
| GET | `/analytics` | `{readiness, mastery[], weaknesses[], trend[], totals}` |
| GET | `/study-plan` | `StudyPlan` atau `null` |
| POST | `/study-plan` | `{exam_date, daily_minutes (15–300), study_days: [1..7]}` → `StudyPlan` |
| PATCH | `/study-plan/items/{id}` | `{done: bool}` |

- `readiness`: `{score, is_capped, exams_needed, components: [{key, label, score, weight}]}`. `score` bernilai `null` bila data kurang; `exams_needed` menyebut kekurangannya.
- `mastery[]`: `{subcategory_id, name, group_name, category_code, answered, mastery, target, is_weak}`. `mastery` 0–1, atau `null` bila belum pernah dikerjakan.
- `weaknesses[]`: bagian `mastery` yang lemah, urut selisih terbesar.
- `trend[]`: `{session_id, title, finished_at, total_score, max_score, passed, sections: {TWK, TIU, TKP}}`
- `totals`: `{exams, practices, questions_answered}`
- `StudyPlan`: `{id, exam_date, daily_minutes, study_days, summary, source, items: [{id, date, kind, subcategory_id, subcategory_name, category_code, minutes, focus, done_at}]}`

## AI

Jatah harian dihitung per permintaan, termasuk yang gagal, karena penyedia AI tetap bisa menagihnya.

| Metode | Jalur | Keterangan |
|---|---|---|
| GET | `/exam-sessions/{id}/answers/{position}/discussion` | `{messages: [{id, role, content, created_at}], remaining_today}` |
| POST | `/exam-sessions/{id}/answers/{position}/discussion` | `{message}` → pesan asisten |
| POST | `/exam-sessions/{id}/answers/{position}/similar` | `{count: 1–5}` → `Generation`, 202 |
| GET | `/ai-generations/{id}` | `Generation` milik sendiri |
| POST | `/exam-sessions/{id}/insight` | `{insight, insight_at}`, dibuat sekali lalu disimpan |

`Generation`: `{id, status, subcategory: {id, name}, difficulty, count, created_count, audience, error, created_at}`

## Admin

Awalan `/admin`. Izin merujuk [PRD bagian 4](PRD.md#4-peran-dan-hak-akses).

| Jalur | Metode | Izin | Keterangan |
|---|---|---|---|
| `/dashboard` | GET | salah satu izin admin | `{users, active_sessions, exams_today, questions_published, questions_in_review, daily: [{date, exams, practices}], bank: [{subcategory, category_code, published, needed}]}` |
| `/users` | GET | `users.manage` | Saring: `search`, `role`, `status` |
| `/users/{id}` | PATCH | `users.manage` | `{role?, status?}`. Tidak bisa mengubah diri sendiri |
| `/exam-types` | GET, POST, PATCH `/{id}` | `catalog.manage` | code, name, is_active |
| `/categories` | GET, POST, PATCH `/{id}`, DELETE `/{id}` | `catalog.manage` | exam_type_id, code, name, scoring_method, mastery_target, position |
| `/subcategories` | GET, POST, PATCH `/{id}`, DELETE `/{id}` | `catalog.manage` | category_id, code, name, group_name, description, requires_image, is_current, position |
| `/exam-packages` | GET, POST, PUT `/{id}`, DELETE `/{id}` | `catalog.manage` | `Package` + `is_published`, `pattern_year?`; kirim `sections[].rules[]`. Terbit ditolak (422) bila stok soal tahun itu kurang |
| `/passing-grades` | GET, POST, PUT `/{id}`, DELETE `/{id}` | `catalog.manage` | name, description, min_total, is_default, items[] |
| `/questions` | GET | `questions.view` | Saring: `search`, `status`, `category_id`, `subcategory_id`, `difficulty`, `origin`, `pattern_year` |
| `/questions/{id}` | GET | `questions.view` | `AdminQuestion` |
| `/questions` | POST | `questions.manage` | subcategory_id, pattern_year?, difficulty, content, image_path, explanation, source, license, options[5] `{content, image_path, weight}` |
| `/questions/{id}` | PUT, DELETE | `questions.manage` | PUT pada soal yang sudah dipakai membuat versi baru, respons berisi soal baru |
| `/questions/similar` | POST | `questions.view` | `{content, except_id?}` → `[{id, content, similarity}]` |
| `/questions/{id}/submit` | POST | `questions.manage` | `draft`/`rejected` → `in_review` |
| `/questions/{id}/review` | POST | `questions.review` | `{decision: approve\|reject, note, version}`; catatan wajib saat menolak. `version` dari `AdminQuestion`; bila isinya sudah berubah, 409 `content_changed` |
| `/questions/{id}/archive` | POST | `questions.review` | |
| `/question-images` | POST | `questions.manage` | multipart `image` → `{path, url}` |
| `/question-imports` | GET, POST | `questions.manage` | multipart `file` → 202 |
| `/question-imports/template` | GET | `questions.manage` | Berkas `.xlsx` |
| `/ai-generations` | GET, POST | `questions.generate` | `{subcategory_id, difficulty, count (1–10), instructions?}` |
| `/exam-sessions` | GET | `sessions.monitor` | `[{id, user: {id, name}, title, mode, status, answered, total, focus_losses, started_at, ends_at}]` yang aktif |
| `/exam-sessions/{id}/finish` | POST | `sessions.monitor` | Kumpulkan paksa |
| `/results` | GET | `results.view` | Saring: `search`, `package_id`, `passed`, `from`, `to` |
| `/results/export` | GET | `results.view` | CSV, saringan sama |
| `/reports` | GET | `reports.view` | `{pass_rate, avg_total, sections: [{category_code, avg, max}], items: [{question_id, content, category_code, subcategory, answered, correct_rate, top_wrong_rate, flag}]}` |
| `/settings` | GET, PUT | `settings.manage` | Objek kunci-nilai |
| `/audit-logs` | GET | `audit.view` | Saring: `action`, `user_id` |

`AdminQuestion`: `{id, subcategory: {id, name}, category: {id, code, scoring_method}, pattern_year, version, difficulty, content, image_path, image_url, explanation, status, origin, source, license, is_private, review_note, replaces_id, options: [{id, position, content, image_path, image_url, weight}], created_by, reviewed_by, reviewed_at, published_at, created_at, usage_count}`

`flag` pada laporan: `suspect_key` (satu opsi salah dipilih lebih banyak daripada kunci dengan selisih di atas 10 poin persen), `too_easy` (> 95% benar), `too_hard` (< 15% benar dengan jawaban salah tersebar), atau `null`. Butir dihitung setelah minimal 20 jawaban.
