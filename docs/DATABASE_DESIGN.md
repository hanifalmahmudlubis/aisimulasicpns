# Desain Database

PostgreSQL 16. Nama tabel jamak bahasa Inggris, kunci utama `bigint` kecuali `exam_sessions` (UUID, karena muncul di URL).

## ERD

```mermaid
erDiagram
  users ||--o{ exam_sessions : mengerjakan
  users ||--o{ study_plans : memiliki
  users }o--o{ roles : "model_has_roles"
  roles }o--o{ permissions : "role_has_permissions"
  exam_types ||--o{ categories : punya
  exam_types ||--o{ exam_packages : punya
  exam_types ||--o{ passing_grades : punya
  categories ||--o{ subcategories : punya
  subcategories ||--o{ questions : punya
  questions ||--|{ question_options : punya
  questions |o--o| questions : "versi pengganti"
  ai_generations |o--o{ questions : menghasilkan
  passing_grades ||--|{ passing_grade_items : punya
  categories ||--o{ passing_grade_items : ambang
  exam_packages ||--|{ exam_package_sections : punya
  categories ||--o{ exam_package_sections : subtes
  exam_package_sections ||--|{ exam_package_rules : distribusi
  subcategories ||--o{ exam_package_rules : submateri
  exam_packages |o--o{ exam_sessions : dipakai
  exam_sessions ||--|{ exam_answers : punya
  questions ||--o{ exam_answers : muncul
  question_options |o--o{ exam_answers : dipilih
  exam_sessions ||--o| exam_results : menghasilkan
  exam_results ||--|{ exam_result_sections : rincian
  exam_answers ||--o{ ai_messages : dibahas
  study_plans ||--|{ study_plan_items : jadwal
  users ||--o{ question_imports : mengunggah
  users ||--o{ ai_generations : meminta
  users ||--o{ audit_logs : melakukan
```

## Tabel

Semua tabel punya `created_at` dan `updated_at` kecuali disebut lain. Tanda **?** berarti boleh kosong.

### Pengguna
| Tabel | Kolom |
|---|---|
| `users` | name, email (unik), password, status (`active`/`suspended`), default_passing_grade_id?, extended_time (bawaan false), show_on_leaderboard (bawaan false), last_seen_at? |
| `roles`, `permissions`, pivot | Dari `spatie/laravel-permission` |

### Katalog
| Tabel | Kolom | Batasan |
|---|---|---|
| `exam_types` | code, name, is_active | code unik |
| `categories` | exam_type_id, code, name, scoring_method (`binary`/`weighted`), mastery_target, position | unik (exam_type_id, code) |
| `subcategories` | category_id, code, name, group_name?, description?, requires_image, is_current, position | unik (category_id, code) |
| `passing_grades` | exam_type_id, name, description?, min_total?, is_default | |
| `passing_grade_items` | passing_grade_id, category_id, min_score | unik pasangan |
| `exam_packages` | exam_type_id, pattern_year?, name, slug (unik), description?, duration_minutes, extended_duration_minutes?, shuffle_questions, shuffle_options, is_published, deleted_at? | durasi > 0 |
| `exam_package_sections` | exam_package_id, category_id, correct_score, wrong_score, blank_score, position | unik (paket, kategori) |
| `exam_package_rules` | exam_package_section_id, subcategory_id, question_count | unik pasangan, count > 0 |

Jumlah soal subtes adalah jumlah `exam_package_rules`, tidak disimpan ulang.

### Bank soal
| Tabel | Kolom |
|---|---|
| `questions` | subcategory_id, pattern_year?, difficulty (`easy`/`medium`/`hard`), content, image_path?, explanation, status (`draft`/`in_review`/`published`/`rejected`/`archived`), origin (`manual`/`import`/`ai`), source, license, content_hash, owner_id?, ai_generation_id?, replaces_id?, created_by?, reviewed_by?, reviewed_at?, review_note?, published_at?, deleted_at? |
| `question_options` | question_id, position, content?, image_path?, weight. Unik (question_id, position) |
| `question_imports` | user_id, filename, path, status, total_rows, imported_rows, errors (jsonb) |

- `pattern_year` = tahun kisi-kisi yang diikuti soal. Paket bertahun hanya mengambil soal tahun itu dan soal tanpa tahun; paket tanpa tahun mengambil dari seluruh bank.
- `subcategories.is_current = false` = hanya ada di kisi-kisi lama (Analogi Kata, Ketidaksamaan Gambar). Tetap bisa dilatih, tetapi tidak dihitung di penguasaan, kesiapan, dan rencana belajar.
- `owner_id` terisi = soal privat hasil "soal serupa". Hanya terlihat oleh pemiliknya sampai disetujui.
- **`question_explanations` tidak dibuat.** Pembahasan selalu tepat satu per soal dan tidak punya siklus hidup sendiri; tabel terpisah hanya menambah join. Dipisah bila nanti ada pembahasan video atau multibahasa.

### Ujian
| Tabel | Kolom |
|---|---|
| `exam_sessions` | id (uuid), user_id, exam_package_id?, mode (`practice`/`tryout`/`pressure`), status (`in_progress`/`paused`/`finished`), config (jsonb), started_at, ends_at?, paused_at?, finished_at?, finish_reason? (`submitted`/`timeout`/`admin`), focus_losses |
| `exam_answers` | exam_session_id, question_id, position, option_order (jsonb), question_option_id?, is_flagged, revision, seconds_spent, answered_at?, score? |
| `exam_results` | exam_session_id (unik), user_id, exam_package_id?, mode, total_score, max_score, passed?, correct_count, wrong_count, blank_count, duration_seconds, insight?, insight_at?, finished_at |
| `exam_result_sections` | exam_result_id, category_id, score, max_score, min_score?, passed?, correct_count, wrong_count, blank_count |

`exam_results` mengulang `user_id`, `exam_package_id`, dan `mode` dari sesi. Denormalisasi ini disengaja: papan peringkat dan tren membaca tabel ini terus-menerus, dan nilainya tidak pernah berubah setelah ditulis.

### AI dan belajar
| Tabel | Kolom |
|---|---|
| `ai_messages` | exam_answer_id, user_id, role (`user`/`assistant`), content, input_tokens, output_tokens |
| `ai_generations` | user_id, source_question_id?, subcategory_id, difficulty, count, audience (`practice`/`bank`), instructions?, status (`pending`/`processing`/`done`/`failed`), created_count, error? |
| `study_plans` | user_id, exam_date, daily_minutes, study_days (jsonb, 1 = Senin), summary?, source (`ai`/`rule`), is_active |
| `study_plan_items` | study_plan_id, date, kind (`practice`/`tryout`/`review`), subcategory_id?, minutes, focus, done_at? |

### Sistem
`settings` (key, value jsonb), `audit_logs` (user_id?, action, subject_type, subject_id, changes jsonb, ip, created_at), `notifications`, `jobs`, `failed_jobs`, `cache`, `sessions`.

## Indeks

| Indeks | Untuk |
|---|---|
| `exam_sessions (user_id) UNIQUE WHERE status IN ('in_progress','paused') AND mode <> 'practice'` | Satu simulasi aktif per peserta |
| `exam_sessions (ends_at) WHERE status = 'in_progress'` | Scheduler kedaluwarsa |
| `exam_answers (exam_session_id, position) UNIQUE`, `(exam_session_id, question_id) UNIQUE` | Simpan jawaban, cegah soal ganda |
| `exam_answers (question_id)` | Statistik butir, "sudah pernah dikerjakan" |
| `questions (subcategory_id, status) WHERE deleted_at IS NULL` | Pemilihan soal |
| `questions (content_hash) UNIQUE WHERE status NOT IN ('archived','rejected') AND deleted_at IS NULL` | Tolak duplikat persis |
| `questions USING gin (content gin_trgm_ops)` | Pencarian dan kemiripan |
| `exam_results (exam_package_id, total_score)`, `(user_id, finished_at)` | Peringkat, tren |
| `study_plans (user_id) UNIQUE WHERE is_active` | Satu rencana aktif |

## Transaksi dan kondisi balapan

| Kejadian | Penanganan |
|---|---|
| Dua tab menekan "Mulai" | Indeks unik parsial; yang kalah menerima sesi yang sudah ada |
| Simpan dan kumpul bersamaan | `SELECT … FOR UPDATE` pada baris sesi |
| Kumpul dua kali, atau kumpul dan scheduler | Kunci yang sama, lalu cek status. `exam_results.exam_session_id` unik sebagai pengaman kedua |
| Simpan tiba terbalik | `WHERE revision < :incoming` |
| Soal diubah saat dikerjakan | Soal yang sudah dipakai tidak diubah, dibuat versi baru |
| Dua peninjau menyetujui bersamaan | Kunci baris soal, periksa status asal |

## Penghapusan

- Soft delete: `questions`, `exam_packages`. Hasil lama masih merujuknya.
- `RESTRICT`: kategori dan submateri yang masih punya soal.
- `CASCADE`: anak yang tidak bermakna tanpa induk (opsi, jawaban, rincian hasil).
- Pengguna tidak dihapus dari panel, hanya ditangguhkan.

## Urutan migrasi

1. Pengguna, izin, infrastruktur bawaan Laravel
2. Katalog: `exam_types` → `categories` → `subcategories` → `passing_grades` → `exam_packages`
3. `ai_generations` → `questions` → `question_options` → `question_imports`
4. `exam_sessions` → `exam_answers` → `exam_results`
5. `ai_messages`, `study_plans`, `settings`, `audit_logs`, `notifications`
6. `pattern_year` dan `is_current` (data lama ditandai 2026)
