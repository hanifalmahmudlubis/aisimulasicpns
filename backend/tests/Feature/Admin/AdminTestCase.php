<?php

namespace Tests\Feature\Admin;

use App\Enums\ExamMode;
use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\PassingGrade;
use App\Models\Question;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\Exam\StartSession;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalog();
    }

    protected function actingRole(string $role): User
    {
        $this->actingAs($user = $this->userAs($role));

        return $user;
    }

    protected function subcategory(string $code): Subcategory
    {
        return Subcategory::where('code', $code)->firstOrFail();
    }

    /** Isi permintaan soal biner yang sah. Opsi pertama adalah kunci. */
    protected function questionPayload(array $changes = []): array
    {
        return [
            'subcategory_id' => $this->subcategory('berhitung')->id, 'difficulty' => 'easy', 'content' => 'Berapakah 7 × 8?',
            'explanation' => 'Tujuh kali delapan sama dengan 56.', 'source' => 'Tim', 'license' => 'Milik platform',
            'options' => array_map(fn ($text, $i) => ['content' => $text, 'weight' => (int) ($i === 0)], ['56', '54', '48', '63', '64'], range(0, 4)),
            ...$changes,
        ];
    }

    /** Berkas sungguhan: berkas palsu Laravel melaporkan tipe dari namanya, jadi pemeriksaan isi tidak teruji. */
    protected function upload(string $name, string $content): UploadedFile
    {
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'unggah'), $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, 'image/png', test: true);
    }

    /** Paket kecil: satu soal nasionalisme dan satu soal pelayanan publik, lengkap dengan soalnya. */
    protected function smallPackage(): ExamPackage
    {
        $package = ExamPackage::create(['exam_type_id' => ExamType::value('id'), 'name' => 'Paket Kecil', 'slug' => 'paket-kecil', 'duration_minutes' => 10, 'is_published' => true]);
        foreach (['TWK' => 'nasionalisme', 'TKP' => 'pelayanan-publik'] as $category => $code) {
            $package->sections()->create(['category_id' => Category::where('code', $category)->value('id'), 'position' => $category === 'TWK' ? 1 : 2])
                ->rules()->create(['subcategory_id' => $this->subcategory($code)->id, 'question_count' => 1]);
            $this->makeQuestion($this->subcategory($code)->id, $category === 'TKP');
        }

        return $package;
    }

    protected function startExam(User $user, ExamPackage $package): ExamSession
    {
        return app(StartSession::class)->exam($user, ExamPackage::withStructure()->findOrFail($package->id), ExamMode::Tryout, PassingGrade::with('items')->where('is_default', true)->first());
    }

    /** @param  array<int, int>  $picks  [posisi opsi => jumlah pemilih] */
    protected function answerInFinishedSessions(Question $question, array $picks): void
    {
        $user = $this->userAs();
        foreach ($picks as $position => $times) {
            for ($i = 0; $i < $times; $i++) {
                $this->answer($user, $question, $position, ['status' => 'finished', 'finished_at' => now()]);
            }
        }
    }

    protected function answer(User $user, Question $question, int $position, array $session = []): void
    {
        $user->examSessions()->create(['mode' => 'practice', 'config' => ['title' => 'Latihan'], 'started_at' => now(), ...$session])
            ->answers()->create([
                'question_id' => $question->id, 'position' => 1, 'option_order' => $question->options()->pluck('id'),
                'question_option_id' => $question->options()->where('position', $position)->value('id'),
            ]);
    }
}
