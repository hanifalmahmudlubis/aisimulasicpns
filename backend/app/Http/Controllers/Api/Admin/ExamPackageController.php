<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PackageResource;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExamPackageController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['per_page' => ['integer', 'between:1,100']]);

        return PackageResource::collection(ExamPackage::withStructure()->latest('id')->paginate($data['per_page'] ?? 20));
    }

    public function store(Request $request): PackageResource
    {
        return $this->save($request, new ExamPackage(['is_published' => false]));
    }

    public function update(Request $request, ExamPackage $package): PackageResource
    {
        return $this->save($request, $package);
    }

    public function destroy(ExamPackage $package): Response
    {
        $package->delete();

        return response()->noContent();
    }

    private function save(Request $request, ExamPackage $package): PackageResource
    {
        $data = $request->validate([
            'exam_type_id' => ['sometimes', 'required', 'integer', 'exists:exam_types,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('exam_packages')->ignore($package)],
            'pattern_year' => ['nullable', 'integer', 'between:2000,2100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'between:1,600'],
            'extended_duration_minutes' => ['nullable', 'integer', 'gte:duration_minutes', 'max:1200'],
            'shuffle_questions' => ['boolean'],
            'shuffle_options' => ['boolean'],
            'is_published' => ['boolean'],
            'sections' => ['required', 'array', 'min:1', 'max:20'],
            'sections.*.category_id' => ['required', 'integer', 'distinct'],
            'sections.*.correct_score' => ['integer', 'between:1,100'],
            'sections.*.wrong_score' => ['integer', 'between:-100,100'],
            'sections.*.blank_score' => ['integer', 'between:-100,100'],
            'sections.*.rules' => ['required', 'array', 'min:1', 'max:100'],
            'sections.*.rules.*.subcategory_id' => ['required', 'integer', 'distinct'],
            'sections.*.rules.*.question_count' => ['required', 'integer', 'between:1,200'],
        ], attributes: ['sections' => 'subtes', 'sections.*.rules' => 'distribusi soal', 'sections.*.rules.*.question_count' => 'jumlah soal', 'pattern_year' => 'tahun pola']);

        $sections = array_values($data['sections']);
        $typeId = $data['exam_type_id'] ?? $package->exam_type_id ?? Category::whereKey($sections[0]['category_id'])->value('exam_type_id');
        $rules = $this->checkStructure($sections, $typeId);
        if ($data['is_published'] ?? $package->is_published) {
            $this->checkStock($rules, array_key_exists('pattern_year', $data) ? $data['pattern_year'] : $package->pattern_year);
        }

        DB::transaction(function () use ($data, $sections, $typeId, $package) {
            if ($package->exists) {
                ExamPackage::lockForUpdate()->findOrFail($package->id);
            }
            $before = $package->exists ? $this->structure($package) : null;

            $package->fill([
                ...Arr::except($data, 'sections'),
                'exam_type_id' => $typeId,
                'slug' => $data['slug'] ?? $package->slug ?? $this->slugFor($data['name']),
            ])->save();

            $package->sections()->delete();
            foreach ($sections as $i => $section) {
                $package->sections()->create([...Arr::except($section, 'rules'), 'position' => $i + 1])->rules()->createMany($section['rules']);
            }

            // Baris subtes tidak dicatat event model, padahal inilah yang mengubah isi ujian.
            if ($before !== null && $before !== ($after = $this->structure($package))) {
                AuditLog::record('exam_package.sections', $package, ['sections' => ['from' => $before, 'to' => $after]]);
            }
        });

        return new PackageResource($package->refresh()->load(['sections.category', 'sections.rules.subcategory']));
    }

    /**
     * Subtes dan submateri harus dari jenis ujian yang sama.
     *
     * @return array<int, array{name: string, count: int}> per submateri
     */
    private function checkStructure(array $sections, ?int $typeId): array
    {
        $categories = Category::with('subcategories')->where('exam_type_id', $typeId)->get()->keyBy('id');
        $rules = $errors = [];

        foreach ($sections as $i => $section) {
            if (! $category = $categories->get($section['category_id'])) {
                $errors["sections.$i.category_id"] = 'Subtes ini bukan bagian dari jenis ujian yang dipilih.';

                continue;
            }
            foreach (array_values($section['rules']) as $j => $rule) {
                if ($subcategory = $category->subcategories->find($rule['subcategory_id'])) {
                    $rules[$subcategory->id] = ['name' => $subcategory->name, 'count' => (int) $rule['question_count']];
                } else {
                    $errors["sections.$i.rules.$j.subcategory_id"] = "Submateri ini bukan bagian dari $category->name.";
                }
            }
        }

        return $errors ? throw ValidationException::withMessages($errors) : $rules;
    }

    private function checkStock(array $rules, ?int $year): void
    {
        $stock = Question::inBank()->ofPattern($year)->whereIn('subcategory_id', array_keys($rules))
            ->groupBy('subcategory_id')->selectRaw('subcategory_id, count(*) as total')->pluck('total', 'subcategory_id');
        $short = array_filter($rules, fn ($rule, $id) => $stock->get($id, 0) < $rule['count'], ARRAY_FILTER_USE_BOTH);

        if ($short) {
            throw ValidationException::withMessages(['is_published' => array_values(array_map(
                fn ($rule, $id) => "Paket belum bisa diterbitkan: soal {$rule['name']} baru {$stock->get($id, 0)} dari {$rule['count']} yang dibutuhkan.",
                $short, array_keys($short),
            ))]);
        }
    }

    private function structure(ExamPackage $package): array
    {
        return $package->sections()->with('rules')->get()->map(fn ($section) => [
            ...$section->only(['category_id', 'correct_score', 'wrong_score', 'blank_score']),
            'rules' => $section->rules->pluck('question_count', 'subcategory_id')->all(),
        ])->all();
    }

    private function slugFor(string $name): string
    {
        $base = Str::limit(Str::slug($name), 200, '') ?: 'paket';
        $taken = ExamPackage::withTrashed()->whereLike('slug', "$base%")->pluck('slug');

        for ($slug = $base, $n = 2; $taken->contains($slug); $n++) {
            $slug = "$base-$n";
        }

        return $slug;
    }
}
