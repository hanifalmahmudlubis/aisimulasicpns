<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\QuestionOrigin;
use App\Enums\QuestionStatus;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Question extends Model
{
    use Audited, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'difficulty' => Difficulty::class,
        'status' => QuestionStatus::class,
        'origin' => QuestionOrigin::class,
        'reviewed_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    /** Soal yang boleh muncul untuk semua peserta. */
    public function scopeInBank(Builder $query): void
    {
        $query->where('questions.status', QuestionStatus::Published)->whereNull('questions.owner_id');
    }

    /** Soal yang boleh dikerjakan peserta ini: bank bersama dan soal AI miliknya yang tidak ditolak. */
    public function scopeAvailableTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $any) => $any->where(fn (Builder $bank) => $bank->inBank())
            ->orWhere(fn (Builder $own) => $own->where('questions.owner_id', $user->id)->where('questions.status', '<>', QuestionStatus::Rejected)));
    }

    /** Soal pola tahun tertentu. Soal tanpa tahun cocok untuk semua tahun. */
    public function scopeOfPattern(Builder $query, ?int $year): void
    {
        $query->when($year, fn (Builder $q) => $q->where(fn (Builder $any) => $any->where('questions.pattern_year', $year)->orWhereNull('questions.pattern_year')));
    }

    /** Berubah bila apa pun yang dinilai peninjau berubah, termasuk kunci dan bobot. */
    public function version(): string
    {
        return md5(json_encode([
            $this->only(['subcategory_id', 'difficulty', 'pattern_year', 'content', 'image_path', 'explanation', 'source', 'license']),
            $this->options->map->only(['content', 'image_path', 'weight']),
        ]));
    }

    /** Sidik isi untuk menolak duplikat persis. Urutan opsi, huruf besar, dan spasi tidak berpengaruh. */
    public static function hashOf(string $content, ?string $image, array $options): string
    {
        $clean = fn (?string $text) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text ?? '')));
        $parts = array_map(fn ($option) => $clean($option['content'] ?? null).'|'.($option['image_path'] ?? ''), $options);
        sort($parts);

        return hash('sha256', $clean($content).'|'.$image.'|'.implode('|', $parts));
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image_path ? Storage::disk('public')->url($this->image_path) : null);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
