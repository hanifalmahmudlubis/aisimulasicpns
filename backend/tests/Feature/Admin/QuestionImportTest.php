<?php

namespace Tests\Feature\Admin;

use App\Enums\JobStatus;
use App\Jobs\ImportQuestions;
use App\Models\Question;
use App\Models\QuestionImport;
use App\Services\Questions\QuestionSheet;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use ZipArchive;

class QuestionImportTest extends AdminTestCase
{
    private const URL = '/api/v1/admin/question-imports';

    private const HEADER = [
        'kode_subtes', 'kode_submateri', 'kesulitan', 'soal', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'kunci',
        'bobot_a', 'bobot_b', 'bobot_c', 'bobot_d', 'bobot_e', 'pembahasan', 'sumber', 'lisensi',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actingRole('editor');
    }

    private function row(array $changes = []): array
    {
        static $number = 0;
        $number++;

        return array_values([...array_combine(self::HEADER, [
            'TIU', 'berhitung', 'mudah', "Soal impor $number", 'satu', 'dua', 'tiga', 'empat', 'lima', 'A', '', '', '', '', '', 'Pembahasan yang cukup panjang.', 'Tim', 'Milik platform',
        ]), ...$changes]);
    }

    private function import(array $rows): TestResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'impor');
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($rows as $row) {
            $writer->addRow($row instanceof Row ? $row : Row::fromValues($row));
        }
        $writer->close();

        $content = file_get_contents($path);
        unlink($path);

        return $this->uploadContent($content);
    }

    private function uploadContent(string $content, string $name = 'soal.xlsx'): TestResponse
    {
        return $this->postJson(self::URL, ['file' => $this->upload($name, $content)]);
    }

    public function test_good_rows_survive_bad_ones(): void
    {
        $this->import([
            self::HEADER,
            $this->row(['soal' => 'Kunci huruf kecil dan angka', 'opsi_a' => 49, 'opsi_b' => 0.5, 'opsi_c' => '51', 'kunci' => 'b', 'kesulitan' => 'Sulit']),
            [''],
            $this->row(['kode_submateri' => 'tidak-ada']),
            ['', '', null],
            $this->row(['kode_subtes' => 'tkp', 'kode_submateri' => 'Pelayanan-Publik', 'kesulitan' => 'medium', 'kunci' => '', 'soal' => 'Bobot angka', 'bobot_a' => 1, 'bobot_b' => 2, 'bobot_c' => '3', 'bobot_d' => 4, 'bobot_e' => 5]),
            $this->row(['kunci' => 'F']),
            $this->row(['pembahasan' => '']),
            $this->row(['soal' => 'Kunci huruf kecil dan angka', 'opsi_a' => 49, 'opsi_b' => 0.5, 'opsi_c' => '51']),
            $this->row(['kesulitan' => 'gampang']),
        ])->assertStatus(202)
            ->assertJsonPath('data.status', 'done')->assertJsonPath('data.total_rows', 7)->assertJsonPath('data.imported_rows', 2)
            ->assertJsonPath('data.errors.*.row', [4, 7, 8, 9, 10])->assertJsonPath('data.filename', 'soal.xlsx');

        $question = Question::where('content', 'Kunci huruf kecil dan angka')->sole();
        $this->assertSame(['draft', 'import', 'hard'], [$question->status->value, $question->origin->value, $question->difficulty->value]);
        $this->assertSame(auth()->id(), $question->created_by);
        $this->assertSame(['49', '0,5', '51', 'empat', 'lima'], $question->options()->pluck('content')->all());
        $this->assertSame([0, 1, 0, 0, 0], $question->options()->pluck('weight')->all());
        $this->assertSame([1, 2, 3, 4, 5], Question::where('content', 'Bobot angka')->sole()->options()->pluck('weight')->all());

        $errors = collect(QuestionImport::sole()->errors)->pluck('message', 'row');
        $this->assertStringContainsString('tidak-ada', $errors[4]);
        $this->assertStringContainsString('Kunci harus A', $errors[7]);
        $this->assertStringContainsStringIgnoringCase('pembahasan', $errors[8]);
        $this->assertStringContainsString('sudah ada', $errors[9]);

        $this->getJson(self::URL)->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.user.name', auth()->user()->name);
    }

    public function test_template_can_be_uploaded_as_is(): void
    {
        $response = $this->get(self::URL.'/template')->assertOk()->assertDownload('templat-impor-soal.xlsx');

        $this->uploadContent($response->streamedContent())->assertStatus(202)->assertJsonPath('data.imported_rows', 2)->assertJsonPath('data.errors', []);
        $this->assertEqualsCanonicalizing(['TIU', 'TKP'], Question::with('subcategory.category')->get()->pluck('subcategory.category.code')->all());
    }

    public function test_a_fraction_that_excel_turned_into_a_date_is_reported(): void
    {
        $cells = $this->row(['opsi_c' => new DateTimeImmutable('2026-02-01')]);

        $this->import([self::HEADER, Row::fromValuesWithStyles($cells, null, [6 => (new Style)->setFormat('d-mmm')])])
            ->assertJsonPath('data.imported_rows', 0)->assertJsonPath('data.errors.0.row', 2)
            ->assertJsonPath('data.errors.0.message', fn ($message) => str_contains($message, 'opsi_c') && str_contains($message, 'tanggal'));
    }

    public function test_unreadable_files_fail_with_a_reason(): void
    {
        $this->uploadContent("PK\x03\x04 bukan excel sungguhan")->assertStatus(202)->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.errors.0.message', fn ($message) => str_contains($message, 'tidak bisa dibaca'));
        $this->import([['soal', 'kunci'], ['Apa?', 'A']])->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.errors.0.message', fn ($message) => str_contains($message, 'kode_subtes'));
        $this->import([])->assertJsonPath('data.status', 'failed');

        $this->uploadContent('a,b,c', 'soal.csv')->assertJsonValidationErrors('file');
        $this->uploadContent('<?php echo 1;')->assertJsonValidationErrors('file');
        $this->assertSame(0, Question::count());
    }

    public function test_row_and_message_limits(): void
    {
        $bad = array_fill(0, 250, $this->row(['kunci' => 'Z']));
        $this->import([self::HEADER, ...$bad])->assertJsonPath('data.total_rows', 250)->assertJsonCount(200, 'data.errors');

        $this->import([self::HEADER, ...array_fill(0, 2001, $this->row())])->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.errors.0.message', fn ($message) => str_contains($message, 'Maksimal 2000 baris'));
        $this->assertSame(0, Question::count());
    }

    public function test_files_built_to_exhaust_the_worker_are_refused_quickly(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'impor');
        $build = function (callable $change) use ($path): string {
            (new QuestionSheet)->writeTemplate($path);
            $zip = new ZipArchive;
            $zip->open($path);
            $change($zip);
            $zip->close();

            return file_get_contents($path);
        };
        $this->beforeApplicationDestroyed(fn () => @unlink($path));
        $sheet = 'xl/worksheets/sheet1.xml';

        $started = microtime(true);
        $this->uploadContent($build(fn ($zip) => $zip->addFromString($sheet, preg_replace('/<row r="3"/', '<row r="2000000000"', $zip->getFromName($sheet)))));
        $this->assertStringContainsString('Maksimal 2000 baris', QuestionImport::latest('id')->first()->errors[0]['message']);

        $this->uploadContent($build(fn ($zip) => $zip->addFromString('xl/besar.xml', str_repeat('0', 51 * 1024 * 1024))));
        $this->assertSame('failed', QuestionImport::latest('id')->first()->status->value);
        $this->assertLessThan(10, microtime(true) - $started);
        $this->assertSame(0, Question::count());
    }

    public function test_oversized_files_are_rejected(): void
    {
        $this->postJson(self::URL, ['file' => UploadedFile::fake()->create('besar.xlsx', 5121)])->assertJsonValidationErrors('file');
    }

    public function test_running_the_job_again_does_not_duplicate(): void
    {
        $this->import([self::HEADER, $this->row(), $this->row()])->assertJsonPath('data.imported_rows', 2);
        $import = QuestionImport::sole();

        ImportQuestions::dispatchSync($import);
        $this->assertSame([2, 2, JobStatus::Done], [Question::count(), $import->fresh()->imported_rows, $import->fresh()->status]);

        // Status tertinggal di `processing`, seperti setelah worker mati.
        $import->update(['status' => JobStatus::Processing]);
        ImportQuestions::dispatchSync($import);
        $this->assertSame(2, Question::count());
        $this->assertSame(JobStatus::Done, $import->fresh()->status);
    }
}
