<?php

namespace App\Services\Questions;

use App\Enums\Difficulty;
use App\Enums\QuestionOrigin;
use App\Enums\QuestionStatus;
use App\Enums\ScoringMethod;
use App\Models\AuditLog;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Satu pintu untuk menulis soal: editor, impor Excel, dan AI melewati aturan yang sama. */
class QuestionWriter
{
    private const SIMILARITY = 0.45;

    /**
     * @param  array  $data  subcategory_id, difficulty, content, image_path, explanation, source, license, options[]{content, image_path, weight}
     * @param  array  $meta  kolom yang tidak boleh diisi pengirim: ai_generation_id, owner_id, replaces_id
     */
    public function create(array $data, QuestionOrigin $origin, QuestionStatus $status, ?User $author, array $meta = []): Question
    {
        $data = $this->validate($data);

        return $this->guardDuplicate(fn () => DB::transaction(function () use ($data, $origin, $status, $author, $meta) {
            $question = Question::create([
                ...Arr::except($data, 'options'), ...$meta,
                'origin' => $origin, 'status' => $status, 'created_by' => $author?->id, 'content_hash' => $this->hash($data),
            ]);
            $this->writeOptions($question, $data['options']);

            return $question;
        }));
    }

    /**
     * Soal yang sudah pernah dikerjakan tidak diubah: versi lama diarsipkan dan versi baru dibuat,
     * agar nilai lama tetap benar. Semua hasil suntingan kembali ke draf untuk ditinjau.
     */
    public function update(Question $question, array $data, User $author): Question
    {
        $data = $this->validate($data);

        return $this->guardDuplicate(fn () => DB::transaction(function () use ($question, $data, $author) {
            $question = Question::lockForUpdate()->findOrFail($question->id);

            if ($question->answers()->exists()) {
                $question->update(['status' => QuestionStatus::Archived]);

                return $this->create($data, $question->origin, QuestionStatus::Draft, $author, ['replaces_id' => $question->id]);
            }

            $before = $this->optionsOf($question);
            $question->update([...Arr::except($data, 'options'), 'status' => QuestionStatus::Draft, 'published_at' => null, 'content_hash' => $this->hash($data)]);
            $question->options()->delete();
            $this->writeOptions($question, $data['options']);

            // Opsi tidak dicatat event model, padahal di situlah kunci jawaban berubah.
            if ($before !== ($after = $this->optionsOf($question)) && auth()->user()?->isStaff()) {
                AuditLog::record('question.options', $question, ['options' => ['from' => $before, 'to' => $after]]);
            }

            return $question->refresh();
        }));
    }

    /** @return Collection<int, Question> berisi kolom tambahan `similarity` */
    public function similar(string $content, ?int $exceptId = null): Collection
    {
        return Question::whereNotIn('status', [QuestionStatus::Archived, QuestionStatus::Rejected])
            // Teks soal gambar memang seragam ("Gambar manakah yang ..."), jadi tidak dibandingkan.
            ->whereNull('image_path')
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->select('id', 'content')->selectRaw('similarity(content, ?) as similarity', [$content])
            ->whereRaw('similarity(content, ?) >= ?', [$content, self::SIMILARITY])
            ->orderByDesc('similarity')->limit(5)->get();
    }

    private function validate(array $data): array
    {
        $subcategoryId = filter_var($data['subcategory_id'] ?? null, FILTER_VALIDATE_INT);
        $subcategory = $subcategoryId === false ? null : Subcategory::with('category')->find($subcategoryId);
        // `bail`: jalur seperti "questions/../.env" harus gugur di regex, sebelum disentuhkan ke disk.
        $image = ['bail', 'nullable', 'string', 'regex:#^questions/[A-Za-z0-9_/-]+\.(png|jpe?g|webp|svg)$#', fn ($attribute, $value, $fail) => Storage::disk('public')->exists($value) || $fail('Gambar tidak ditemukan. Unggah ulang.')];

        $validator = Validator::make($data, [
            'subcategory_id' => ['required', 'integer', 'exists:subcategories,id'],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'pattern_year' => ['nullable', 'integer', 'between:2000,2100'],
            'content' => ['required', 'string', 'max:5000'],
            'image_path' => [$subcategory?->requires_image ? 'required' : 'nullable', ...$image],
            'explanation' => ['required', 'string', 'min:10', 'max:5000'],
            'source' => ['required', 'string', 'max:255'],
            'license' => ['required', 'string', 'max:255'],
            'options' => ['required', 'array', 'size:'.config('cpns.options_per_question')],
            'options.*.content' => ['nullable', 'string', 'max:1000', 'required_without:options.*.image_path'],
            'options.*.image_path' => $image,
            'options.*.weight' => ['required', 'integer'],
        ], attributes: [
            'subcategory_id' => 'submateri', 'difficulty' => 'tingkat kesulitan', 'pattern_year' => 'tahun pola', 'content' => 'soal', 'image_path' => 'gambar soal',
            'explanation' => 'pembahasan', 'source' => 'sumber', 'license' => 'lisensi', 'options' => 'opsi', ...$this->optionLabels(),
        ]);

        $validator->after(function ($validator) use ($data, $subcategory) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $weights = collect($data['options'])->pluck('weight')->map(fn ($weight) => (int) $weight)->sort()->values()->all();

            if ($subcategory->category->scoring_method === ScoringMethod::Weighted) {
                if ($weights !== range(1, config('cpns.max_option_weight'))) {
                    $validator->errors()->add('options', 'Bobot opsi harus 1, 2, 3, 4, dan 5, masing-masing sekali.');
                }
            } elseif ($weights !== [0, 0, 0, 0, 1]) {
                $validator->errors()->add('options', 'Harus ada tepat satu kunci jawaban.');
            }

            $texts = array_map(fn ($option) => mb_strtolower(trim($option['content'] ?? '')).'|'.($option['image_path'] ?? ''), $data['options']);
            if (count(array_unique($texts)) < count($texts)) {
                $validator->errors()->add('options', 'Ada opsi yang isinya sama.');
            }
        });

        // Yang tidak dikirim berarti dikosongkan, sama dengan yang dihitung sidik isinya.
        return ['image_path' => null, 'pattern_year' => null, ...$validator->validate()];
    }

    /** "bobot opsi C" lebih mudah dicari di Excel daripada "options.2.weight". */
    private function optionLabels(): array
    {
        $labels = [];
        foreach (range(1, config('cpns.options_per_question')) as $number) {
            $letter = chr(64 + $number);
            $labels += [
                'options.'.($number - 1).'.content' => "opsi $letter",
                'options.'.($number - 1).'.image_path' => "gambar opsi $letter",
                'options.'.($number - 1).'.weight' => "bobot opsi $letter",
            ];
        }

        return $labels;
    }

    private function optionsOf(Question $question): array
    {
        return $question->options()->get(['content', 'image_path', 'weight'])->toArray();
    }

    private function writeOptions(Question $question, array $options): void
    {
        // Satu INSERT, bukan lima: impor 2000 baris harus selesai di bawah batas waktu antrean.
        $rows = array_map(fn ($option, $index) => [
            'question_id' => $question->id,
            'position' => $index + 1,
            'content' => $option['content'] ?? null,
            'image_path' => $option['image_path'] ?? null,
            'weight' => $option['weight'],
        ], array_values($options), array_keys(array_values($options)));

        // ID berurutan mengikuti urutan tulis. Tanpa diacak, peserta bisa menebak bobot TKP dari ID opsi.
        QuestionOption::insert(Arr::shuffle($rows));
    }

    private function hash(array $data): string
    {
        return Question::hashOf($data['content'], $data['image_path'] ?? null, $data['options']);
    }

    private function guardDuplicate(callable $write): Question
    {
        try {
            return $write();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['content' => 'Soal yang sama persis sudah ada di bank soal.']);
        }
    }
}
