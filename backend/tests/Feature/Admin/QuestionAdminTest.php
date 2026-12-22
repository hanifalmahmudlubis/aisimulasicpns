<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Question;
use Illuminate\Support\Facades\Storage;

class QuestionAdminTest extends AdminTestCase
{
    private const URL = '/api/v1/admin/questions';

    public function test_editor_writes_and_reviewer_publishes(): void
    {
        $editor = $this->actingRole('editor');
        $id = $this->postJson(self::URL, $this->questionPayload())->assertCreated()
            ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.origin', 'manual')->assertJsonPath('data.created_by', $editor->name)
            ->assertJsonPath('data.usage_count', 0)->assertJsonPath('data.is_private', false)->assertJsonPath('data.category.code', 'TIU')
            ->assertJsonStructure(['data' => [
                'id', 'subcategory' => ['id', 'name'], 'category' => ['id', 'code', 'scoring_method'], 'difficulty', 'content', 'image_path', 'image_url',
                'explanation', 'status', 'origin', 'source', 'license', 'is_private', 'review_note', 'replaces_id',
                'options' => [['id', 'position', 'content', 'image_path', 'image_url', 'weight']], 'created_by', 'reviewed_by', 'reviewed_at', 'published_at', 'created_at', 'usage_count',
            ]])->json('data.id');

        $this->postJson(self::URL."/$id/submit")->assertOk()->assertJsonPath('data.status', 'in_review');
        $this->postJson(self::URL."/$id/submit")->assertConflict()->assertJsonPath('code', 'invalid_transition');

        // Editor tidak bisa menerbitkan soalnya sendiri, lewat jalur mana pun.
        $this->postJson(self::URL."/$id/review", ['decision' => 'approve'])->assertForbidden();
        $this->putJson(self::URL."/$id", $this->questionPayload(['status' => 'published']))->assertOk()->assertJsonPath('data.status', 'draft');
        $this->postJson(self::URL, $this->questionPayload(['content' => 'Langsung terbit?', 'status' => 'published', 'published_at' => now()]))->assertJsonPath('data.status', 'draft')->assertJsonPath('data.published_at', null);
        $this->postJson(self::URL."/$id/submit")->assertOk();

        $reviewer = $this->actingRole('peninjau');
        $this->postJson(self::URL."/$id/archive")->assertConflict();
        $review = ['decision' => 'approve', 'version' => $this->getJson(self::URL."/$id")->json('data.version')];
        $this->postJson(self::URL."/$id/review", $review)->assertOk()
            ->assertJsonPath('data.status', 'published')->assertJsonPath('data.reviewed_by', $reviewer->name)->assertJsonPath('data.published_at', fn ($at) => $at !== null);
        $this->postJson(self::URL."/$id/review", $review)->assertConflict();
        $this->assertSame('Soal disetujui', $editor->notifications()->sole()->data['title']);

        $change = AuditLog::where('action', 'question.updated')->where('user_id', $reviewer->id)->sole()->changes;
        $this->assertEquals(['from' => 'in_review', 'to' => 'published'], $change['status']);

        $this->postJson(self::URL."/$id/archive")->assertOk()->assertJsonPath('data.status', 'archived');
    }

    public function test_content_changed_while_reviewing_must_be_read_again(): void
    {
        $question = $this->makeQuestion($this->subcategory('berhitung')->id, attributes: ['status' => 'in_review']);
        $this->actingRole('peninjau');
        $url = self::URL."/$question->id";
        $read = $this->getJson($url)->json('data.version');
        $this->postJson("$url/review", ['decision' => 'approve'])->assertJsonValidationErrors('version');

        // Hanya kuncinya yang dipindah; teksnya sama persis.
        $question->options()->where('position', 1)->update(['weight' => 0]);
        $question->options()->where('position', 2)->update(['weight' => 1]);
        $this->postJson("$url/review", ['decision' => 'approve', 'version' => $read])->assertConflict()->assertJsonPath('code', 'content_changed');
        $this->assertSame('in_review', $question->fresh()->status->value);

        $this->postJson("$url/review", ['decision' => 'approve', 'version' => $this->getJson($url)->json('data.version')])->assertOk();
    }

    public function test_option_ids_do_not_follow_the_written_order(): void
    {
        $this->actingRole('editor');
        $orders = [];
        foreach (range(1, 6) as $i) {
            $data = $this->postJson(self::URL, $this->questionPayload(['content' => "Soal acak $i"]))->assertCreated()->json('data');
            $this->assertSame('56', $data['options'][0]['content']); // Urutan tampil tetap.
            $orders[] = array_column($data['options'], 'id');
        }
        // Peluang keenamnya kebetulan urut: (1/120)^6.
        $this->assertNotEmpty(array_filter($orders, fn ($ids) => $ids !== collect($ids)->sort()->values()->all()));
    }

    public function test_pattern_year_is_saved_filtered_and_optional(): void
    {
        $this->actingRole('editor');
        $id = $this->postJson(self::URL, $this->questionPayload(['pattern_year' => 2023]))->assertCreated()->assertJsonPath('data.pattern_year', 2023)->json('data.id');
        $this->postJson(self::URL, $this->questionPayload(['content' => 'Tanpa tahun']))->assertJsonPath('data.pattern_year', null);
        $this->postJson(self::URL, $this->questionPayload(['content' => 'Tahun aneh', 'pattern_year' => 23]))->assertJsonValidationErrors('pattern_year');

        $this->assertSame([$id], $this->getJson(self::URL.'?pattern_year=2023')->json('data.*.id'));
    }

    public function test_rejection_needs_a_note_and_reaches_the_author(): void
    {
        $editor = $this->userAs('editor');
        $question = $this->makeQuestion($this->subcategory('berhitung')->id, attributes: ['status' => 'in_review', 'created_by' => $editor->id]);
        $orphan = $this->makeQuestion($this->subcategory('berhitung')->id, attributes: ['status' => 'in_review']);
        $this->actingRole('peninjau');

        $this->postJson(self::URL."/$question->id/review", ['decision' => 'reject'])->assertJsonValidationErrors('note');
        $this->postJson(self::URL."/$question->id/review", ['decision' => 'reject', 'note' => 'Kunci keliru.', 'version' => $question->fresh()->version()])->assertOk()
            ->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.review_note', 'Kunci keliru.')->assertJsonPath('data.published_at', null);
        $this->assertStringContainsString('Kunci keliru.', $editor->notifications()->sole()->data['body']);
        $this->postJson(self::URL."/$orphan->id/review", ['decision' => 'reject', 'note' => 'Tanpa pembuat.', 'version' => $orphan->fresh()->version()])->assertOk();

        $this->actingAs($editor);
        $this->postJson(self::URL."/$question->id/submit")->assertOk()->assertJsonPath('data.status', 'in_review');
    }

    public function test_resubmitting_a_rejected_twin_is_a_validation_error(): void
    {
        $this->actingRole('editor');
        $rejected = $this->postJson(self::URL, $this->questionPayload())->json('data.id');
        Question::whereKey($rejected)->update(['status' => 'rejected']);
        $this->postJson(self::URL, $this->questionPayload())->assertCreated();

        $this->postJson(self::URL."/$rejected/submit")->assertJsonValidationErrors('content');
        $this->postJson(self::URL, $this->questionPayload(['content' => '  berapakah 7 ×  8? ']))->assertJsonValidationErrors('content');
    }

    public function test_editing_a_used_question_creates_a_new_version(): void
    {
        $this->actingRole('editor');
        $used = $this->makeQuestion($this->subcategory('berhitung')->id);
        $this->answer($this->userAs(), $used, 1);
        $oldOptions = $used->options()->pluck('content')->all();

        $new = $this->putJson(self::URL."/$used->id", $this->questionPayload())->assertSuccessful()
            ->assertJsonPath('data.replaces_id', $used->id)->assertJsonPath('data.status', 'draft')->json('data.id');

        $this->assertNotSame($used->id, $new);
        $used->refresh();
        $this->assertSame('archived', $used->status->value);
        $this->assertSame($oldOptions, $used->options()->pluck('content')->all());

        $this->putJson(self::URL."/$new", $this->questionPayload(['content' => 'Belum dipakai, diubah di tempat']))->assertOk()->assertJsonPath('data.id', $new);
    }

    public function test_changing_only_the_key_is_audited(): void
    {
        $this->actingRole('editor');
        $id = $this->postJson(self::URL, $this->questionPayload())->json('data.id');
        $payload = $this->questionPayload();
        [$payload['options'][0]['weight'], $payload['options'][1]['weight']] = [0, 1];

        $this->putJson(self::URL."/$id", $payload)->assertOk()->assertJsonPath('data.options.1.weight', 1);

        $changes = AuditLog::where('action', 'question.options')->sole()->changes['options'];
        $this->assertSame([1, 0], [$changes['from'][0]['weight'], $changes['to'][0]['weight']]);
    }

    public function test_leaving_out_the_image_removes_it(): void
    {
        Storage::fake('public')->put('questions/a.png', 'x');
        $this->actingRole('editor');
        $id = $this->postJson(self::URL, $this->questionPayload(['image_path' => 'questions/a.png']))->assertJsonPath('data.image_url', '/storage/questions/a.png')->json('data.id');

        $this->putJson(self::URL."/$id", $this->questionPayload())->assertOk()->assertJsonPath('data.image_path', null);
        $this->postJson(self::URL, $this->questionPayload(['image_path' => 'questions/../../.env']))->assertJsonValidationErrors('image_path');
    }

    public function test_question_rules(): void
    {
        $this->actingRole('editor');
        $options = $this->questionPayload()['options'];
        $tkp = $this->subcategory('pelayanan-publik')->id;

        $twoKeys = $options;
        $twoKeys[1]['weight'] = 1;
        $this->postJson(self::URL, $this->questionPayload(['options' => $twoKeys]))->assertJsonValidationErrors('options');
        $this->postJson(self::URL, $this->questionPayload(['options' => array_slice($options, 0, 4)]))->assertJsonValidationErrors('options');
        $this->postJson(self::URL, $this->questionPayload(['subcategory_id' => $tkp]))->assertJsonValidationErrors('options');
        $this->postJson(self::URL, $this->questionPayload(['subcategory_id' => $this->subcategory('serial-gambar')->id]))->assertJsonValidationErrors('image_path');
        foreach (['abc', [1], 999999] as $bad) {
            $this->postJson(self::URL, $this->questionPayload(['subcategory_id' => $bad]))->assertJsonValidationErrors('subcategory_id');
        }
        $weighted = array_map(fn ($option, $i) => [...$option, 'weight' => 5 - $i], $options, range(0, 4));
        $this->postJson(self::URL, $this->questionPayload(['subcategory_id' => $tkp, 'options' => $weighted]))->assertCreated();
    }

    public function test_private_questions_are_only_visible_while_in_review(): void
    {
        $owner = $this->userAs();
        $attributes = ['owner_id' => $owner->id, 'created_by' => $owner->id, 'origin' => 'ai'];
        $waiting = $this->makeQuestion($this->subcategory('berhitung')->id, attributes: [...$attributes, 'status' => 'in_review']);
        $hidden = $this->makeQuestion($this->subcategory('berhitung')->id, attributes: [...$attributes, 'status' => 'rejected']);
        $this->actingRole('admin');

        $this->getJson(self::URL)->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $waiting->id)->assertJsonPath('data.0.is_private', true);
        $this->getJson(self::URL."/$waiting->id")->assertOk();
        $this->getJson(self::URL."/$hidden->id")->assertNotFound();
        $this->putJson(self::URL."/$waiting->id", $this->questionPayload())->assertNotFound();
        $this->deleteJson(self::URL."/$waiting->id")->assertNotFound();
        $this->postJson(self::URL."/$hidden->id/submit")->assertNotFound();

        $this->postJson(self::URL."/$waiting->id/review", ['decision' => 'approve', 'version' => $waiting->fresh()->version()])->assertOk()->assertJsonPath('data.is_private', false);
        $this->assertTrue(Question::inBank()->whereKey($waiting->id)->exists());
        $this->assertSame(1, $owner->notifications()->count());
    }

    public function test_list_filters(): void
    {
        $this->actingRole('peninjau');
        $first = $this->makeQuestion($this->subcategory('berhitung')->id, attributes: ['content' => 'Diskon 50% dari harga', 'difficulty' => 'hard']);
        $this->makeQuestion($this->subcategory('silogisme')->id, attributes: ['origin' => 'ai']);
        $this->makeQuestion($this->subcategory('nasionalisme')->id, attributes: ['status' => 'draft']);
        $deleted = $this->makeQuestion($this->subcategory('nasionalisme')->id);
        $deleted->delete();
        $total = fn (string $query) => $this->getJson(self::URL."?$query")->assertOk()->json('meta.total');

        $this->assertSame(3, $total('per_page=1'));
        $this->assertSame(1, $total('search='.urlencode('50%')));
        $this->assertSame(1, $total('status=draft'));
        $this->assertSame(2, $total('category_id='.$first->subcategory->category_id));
        $this->assertSame(1, $total("subcategory_id=$first->subcategory_id"));
        $this->assertSame(1, $total('difficulty=hard'));
        $this->assertSame(1, $total('origin=ai'));
        $this->getJson(self::URL.'?status=entah')->assertUnprocessable();
    }

    public function test_similar_questions_are_found(): void
    {
        $this->actingRole('editor');
        $question = $this->makeQuestion($this->subcategory('berhitung')->id, attributes: ['content' => 'Sebuah toko memberi diskon dua puluh persen untuk semua barang']);

        $this->postJson(self::URL.'/similar', ['content' => 'Sebuah toko memberi diskon tiga puluh persen untuk semua barang'])->assertOk()
            ->assertJsonPath('data.0.id', $question->id)->assertJsonPath('data.0.similarity', fn ($value) => $value > 0.45 && $value < 1);
        $this->postJson(self::URL.'/similar', ['content' => $question->content, 'except_id' => $question->id])->assertJsonPath('data', []);
    }

    public function test_delete_is_soft(): void
    {
        $this->actingRole('editor');
        $question = $this->makeQuestion($this->subcategory('berhitung')->id);

        $this->deleteJson(self::URL."/$question->id")->assertNoContent();
        $this->assertSoftDeleted($question);
        $this->getJson(self::URL."/$question->id")->assertNotFound();
        $this->assertSame('question.deleted', AuditLog::latest('id')->value('action'));
    }

    public function test_image_upload_checks_the_content(): void
    {
        $disk = Storage::fake('public');
        $this->actingRole('editor');
        $url = '/api/v1/admin/question-images';

        $image = function (string $encoder): string {
            ob_start();
            $encoder(imagecreatetruecolor(20, 20));

            return ob_get_clean();
        };

        // Nama dan tipe dari pengirim diabaikan: isinya JPG, jadi disimpan sebagai JPG.
        foreach (['png' => $image('imagepng'), 'jpg' => $image('imagejpeg'), 'webp' => $image('imagewebp')] as $extension => $content) {
            $path = $this->postJson($url, ['image' => $this->upload('../soal.png', $content)])->assertCreated()->assertJsonPath('data.url', fn ($url) => str_starts_with($url, '/storage/questions/'))->json('data.path');
            $this->assertMatchesRegularExpression("#^questions/[A-Za-z0-9]{40}\\.$extension$#", $path);
            $disk->assertExists($path);
        }
        $this->postJson(self::URL, $this->questionPayload(['image_path' => $path]))->assertCreated();

        $rejected = [
            'svg' => $this->upload('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            'svg berkedok png' => $this->upload('gambar.png', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"/>'),
            'php berkedok png' => $this->upload('gambar.png', '<?php echo shell_exec($_GET["c"]);'),
            'kepala png tanpa gambar' => $this->upload('gambar.png', "\x89PNG\r\n\x1a\n<?php echo 1;"),
            'gif' => $this->upload('gambar.png', $image('imagegif')),
            'php berisi png' => $this->upload('gambar.php', $image('imagepng')),
            'terlalu besar' => $this->upload('besar.png', $image('imagepng').str_repeat('x', 2 * 1024 * 1024)),
        ];
        foreach ($rejected as $name => $file) {
            $this->assertSame(422, $this->postJson($url, ['image' => $file])->getStatusCode(), $name);
        }
        $this->assertCount(3, $disk->allFiles());
    }
}
