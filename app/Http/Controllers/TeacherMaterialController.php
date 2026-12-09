<?php

namespace App\Http\Controllers;

use App\Models\LearningClass;
use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeacherMaterialController extends Controller
{
    private const TYPES = ['flashcard', 'artikel', 'foto', 'coding'];
    private const DEMO_CLASS_CODE = 'DEMOPWT';

    private const EVALUATION_TEMPLATES = [
        'matching',
        'code_choice',
        'flowchart',
        'coding_blocks',
    ];

    private const FLASHCARD_MASCOTS = [
        'guru_cheers.png',
        'guru_grade.png',
        'guru_konten.png',
        'guru_peek.png',
        'guru_think.png',
        'mascot_add_class.png',
        'mascot_angry.png',
        'mascot_card.png',
        'mascot_cheers.png',
        'mascot_class.png',
        'mascot_dashboard.png',
        'mascot_happy.png',
        'mascot_join.png',
        'mascot_loveya.png',
        'mascot_peek.png',
        'mascot_peeking.png',
        'mascot_run.png',
        'mascot_shock.png',
        'mascot_think.png',
        'mascot_what.png',
    ];

    private const PYTHON_RESERVED = [
        'False', 'None', 'True', 'and', 'as', 'assert',
        'async', 'await', 'break', 'case', 'class',
        'continue', 'def', 'del', 'elif', 'else',
        'except', 'finally', 'for', 'from', 'global',
        'if', 'import', 'in', 'is', 'lambda', 'match',
        'nonlocal', 'not', 'or', 'pass', 'raise',
        'return', 'try', 'while', 'with', 'yield',
        'print', 'input', 'int', 'str', 'float',
        'bool', 'type',
    ];

    /*
    |--------------------------------------------------------------------------
    | 1. DAFTAR MATERI GURU
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $materials = LearningMaterial::query()
            ->where('teacher_id', Auth::id())
            ->whereDoesntHave('learningClass', fn ($query) =>
                $query->where('join_code', self::DEMO_CLASS_CODE))
            ->with('learningClass:id,name')
            ->latest()
            ->get();

        return view('guru.studio-konten.materi.daftar-materi', compact('materials'));
    }

    /*
    |--------------------------------------------------------------------------
    | 2. BUAT MATERI
    |--------------------------------------------------------------------------
    */

    public function create(string $type): View
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        return view($this->editorView($type), [
            'type' => $type,
            'material' => null,
            'classes' => $this->teacherClasses(),
            'teacherCoding' => $type === 'coding' ? [] : null,
            'teacherLevelOptions' => $this->teacherLevelOptions(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. SIMPAN MATERI BARU
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        $type = (string) $request->input('type');

        abort_unless(in_array($type, self::TYPES, true), 404);

        return $this->saveMaterial($request, $type);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. EDIT MATERI
    |--------------------------------------------------------------------------
    */

    public function edit(LearningMaterial $material): View
    {
        $this->authorizeTeacher($material);

        abort_unless(
            in_array($material->type, self::TYPES, true),
            404
        );

        return view($this->editorView($material->type), [
            'type' => $material->type,
            'material' => $material,
            'classes' => $this->teacherClasses(),
            'teacherCoding' => $material->type === 'coding'
                ? ($material->content['coding'] ?? [])
                : null,
            'teacherLevelOptions' => $this->teacherLevelOptions(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. UPDATE MATERI
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        LearningMaterial $material
    ): RedirectResponse {
        $this->authorizeTeacher($material);

        abort_unless(
            in_array($material->type, self::TYPES, true),
            404
        );

        return $this->saveMaterial(
            $request,
            $material->type,
            $material
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 6. PILIH EDITOR
    |--------------------------------------------------------------------------
    */

    
    private function editorView(string $type): string
    {
        return match ($type) {
            'coding' => 'guru.studio-konten.materi.editor-coding-python',
            'artikel', 'foto' => 'guru.studio-konten.materi.editor-materi-bergambar',
            default => 'guru.studio-konten.materi.editor-materi',
        };
    }


    private function teacherLevelOptions()
    {
        return LearningLevel::query()
            ->where('teacher_id', Auth::id())
            ->orderBy('learning_class_id')
            ->orderBy('position')
            ->get([
                'id',
                'learning_class_id',
                'position',
                'title',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 7. VALIDASI DAN SIMPAN
    |--------------------------------------------------------------------------
    */

    private function saveMaterial(
        Request $request,
        string $type,
        ?LearningMaterial $material = null
    ): RedirectResponse {

        /*
        |----------------------------------------------------------------------
        | VALIDASI UMUM
        |----------------------------------------------------------------------
        */

        $public = $request->input('learning_class_id') === 'public';
        if ($material && ($material->visibility === 'public' || $material->learning_class_id) && $public !== ($material->visibility === 'public')) {
            throw ValidationException::withMessages(['learning_class_id' => 'Target materi yang sudah ditempatkan tidak dapat diubah. Buat materi baru untuk target lain.']);
        }
        if ($public) $request->merge(['public_target'=>'public','learning_class_id'=>null,'learning_level_id'=>null,'level_mode'=>'unassigned']);
        $rules = [
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'level' => [
                'required',
                Rule::in(['SD', 'SMP', 'SMA']),
            ],

            'status' => [
                'required',
                Rule::in(['draft', 'published']),
            ],

            'learning_class_id' => [
                'nullable',
                Rule::requiredIf(!$public && $request->input('status') === 'published'),
                'integer',
                Rule::exists('learning_classes', 'id')
                    ->where('teacher_id', $request->user()->id)
                    ->whereNot(
                        'join_code',
                        self::DEMO_CLASS_CODE
                    ),
            ],

            'level_mode' => [
                'nullable',
                Rule::in([
                    'new',
                    'existing',
                    'unassigned',
                ]),
            ],

            'learning_level_id' => [
                'nullable',
                'integer',
                Rule::exists('learning_levels', 'id')
                    ->where(
                        'teacher_id',
                        $request->user()->id
                    ),
            ],

            'new_level_title' => [
                'nullable',
                'string',
                'max:255',
            ],

            /*
            | PILIHAN MODE MATERI
            */

            'content_mode' => [
                'nullable',
                Rule::in([
                    'material_only',
                    'material_evaluation',
                ]),
            ],

            /*
            | EMPAT TEMPLATE EVALUASI
            */

            'evaluation_template' => [
                'nullable',
                Rule::in(self::EVALUATION_TEMPLATES),
            ],
        ];

        /*
        |----------------------------------------------------------------------
        | VALIDASI FLASHCARD
        |----------------------------------------------------------------------
        */

        if ($type === 'flashcard') {

            $rules += [
                'cards' => [
                    'required',
                    'array',
                    'min:1',
                    'max:50',
                ],

                'cards.*.label' => [
                    'nullable',
                    'string',
                    'max:100',
                ],

                'cards.*.front' => [
                    'required',
                    'string',
                    'max:500',
                ],

                'cards.*.front_note' => [
                    'nullable',
                    'string',
                    'max:500',
                ],

                'cards.*.back' => [
                    'required',
                    'string',
                    'max:1000',
                ],

                'cards.*.back_note' => [
                    'nullable',
                    'string',
                    'max:500',
                ],

                'cards.*.mascot' => [
                    'nullable',
                    Rule::in(self::FLASHCARD_MASCOTS),
                ],

                'cards.*.icon' => [
                    'nullable',
                    Rule::in([
                        'monitor',
                        'keyboard',
                        'text',
                        'number',
                        'box',
                        'loop',
                        'branch',
                        'note',
                    ]),
                ],
            ];

        /*
        |----------------------------------------------------------------------
        | VALIDASI CODING PYTHON
        |----------------------------------------------------------------------
        */

        } elseif ($type === 'coding') {

            $rules += [
                'coding' => [
                    'required',
                    'array',
                ],

                'coding.instruction' => [
                    'required',
                    'string',
                    'max:1000',
                ],

                'coding.variable' => [
                    'required',
                    'string',
                    'max:40',
                    'regex:/^[A-Za-z_][A-Za-z0-9_]*$/',
                    Rule::notIn(self::PYTHON_RESERVED),
                ],

                'coding.condition' => [
                    'required',
                    Rule::in([
                        'even',
                        'odd',
                        'gte',
                        'gt',
                        'lte',
                        'lt',
                    ]),
                ],

                'coding.threshold' => [
                    Rule::requiredIf(fn () => in_array(
                        $request->input('coding.condition'),
                        ['gte', 'gt', 'lte', 'lt'],
                        true
                    )),
                    'nullable',
                    'integer',
                    'between:-1000000,1000000',
                ],

                'coding.yes_output' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'coding.no_output' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'coding.test_input' => [
                    'required',
                    'integer',
                    'between:-1000000,1000000',
                ],

                'coding.flowchart_json' => [
                    'required',
                    'string',
                    'json',
                    'max:50000',
                ],

                'coding.example_code' => [
                    'required_if:status,published',
                    'nullable',
                    'string',
                    'max:30000',
                ],

                'coding.starter_code' => [
                    'nullable',
                    'string',
                    'max:30000',
                ],

                'coding.show_example_to_students' => [
                    'sometimes',
                    'boolean',
                ],
            ];

        /*
        |----------------------------------------------------------------------
        | VALIDASI ARTIKEL DAN FOTO
        |----------------------------------------------------------------------
        */

        } else {

            $rules += [
                'blocks' => [
                    'required',
                    'array',
                    'min:1',
                    'max:20',
                ],

                'blocks.*.heading' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'blocks.*.body' => [
                    'required',
                    'string',
                    'max:10000',
                ],

                'blocks.*.caption' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'blocks.*.existing_image' => [
                    'nullable',
                    'string',
                    'max:500',
                ],

                'blocks.*.image' => [
                    'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:4096',
                ],
            ];
        }

        /*
        |----------------------------------------------------------------------
        | JALANKAN VALIDASI
        |----------------------------------------------------------------------
        */

        $data = $request->validate($rules);

        $classId = $data['learning_class_id'] ?? null;

        $previousSetup =
            $material?->content['level_setup'] ?? [];

        /*
        |----------------------------------------------------------------------
        | PILIH MODE PEMBELAJARAN
        |
        | Materi Saja:
        | material_only
        |
        | Materi + Evaluasi:
        | material_evaluation
        |
        | Jika edit materi lama, mode lama dipertahankan.
        |----------------------------------------------------------------------
        */

        $contentMode = $data['content_mode']
            ?? (
                $previousSetup['content_mode']
                ?? 'material_only'
            );

        /*
        |----------------------------------------------------------------------
        | PILIH TEMPLATE EVALUASI
        |----------------------------------------------------------------------
        */

        $evaluationTemplate =
            $contentMode === 'material_evaluation'
                ? (
                    $data['evaluation_template']
                    ?? (
                        $previousSetup['evaluation_template']
                        ?? null
                    )
                )
                : null;

        if (
            $contentMode === 'material_evaluation' &&
            !in_array(
                $evaluationTemplate,
                self::EVALUATION_TEMPLATES,
                true
            )
        ) {
            throw ValidationException::withMessages([
                'evaluation_template' =>
                    'Pilih satu template evaluasi terlebih dahulu.',
            ]);
        }

        /*
        |----------------------------------------------------------------------
        | PENEMPATAN LEVEL
        |
        | Jika panel penempatan dihapus:
        | - Materi baru otomatis membuat level baru.
        | - Edit materi lama tetap pada level sebelumnya.
        | - Jika pindah kelas, buat level baru.
        |----------------------------------------------------------------------
        */

        $previousLevelId =
            $material?->learning_level_id;

        $sameClass =
            $material !== null
            && $classId !== null
            && (int) $material->learning_class_id
                === (int) $classId;

        $defaultLevelMode =
            $sameClass && $previousLevelId
                ? 'existing'
                : 'new';

        $levelMode = $data['level_mode']
            ?? $defaultLevelMode;

        $selectedLevelId =
            $data['learning_level_id']
            ?? (
                $sameClass
                    ? $previousLevelId
                    : null
            );

        $existingLevel = null;

        if (
            $classId !== null &&
            $levelMode === 'existing'
        ) {
            $existingLevel = LearningLevel::query()
                ->where(
                    'teacher_id',
                    $request->user()->id
                )
                ->where(
                    'learning_class_id',
                    $classId
                )
                ->find($selectedLevelId);

            if (!$existingLevel) {
                throw ValidationException::withMessages([
                    'learning_level_id' =>
                        'Pilih level yang valid dari kelas tujuan.',
                ]);
            }
        }

        if ($contentMode === 'material_evaluation') {
            if (!$public && (!$classId || $levelMode === 'unassigned')) {
                throw ValidationException::withMessages([
                    'learning_class_id' => 'Pilih kelas tujuan agar materi dan evaluasi dapat memakai level yang sama.',
                ]);
            }
            if ($evaluationTemplate === 'coding_blocks') {
                throw ValidationException::withMessages([
                    'evaluation_template' => 'Editor Coding Blocks belum tersedia. Pilih template lain.',
                ]);
            }
            if ($evaluationTemplate === 'flowchart' && $data['level'] === 'SD') {
                throw ValidationException::withMessages([
                    'evaluation_template' => 'Flowchart hanya tersedia untuk SMP dan SMA.',
                ]);
            }
        }

        /*
        | Materi terbit wajib memiliki kelas dan level.
        */

        if (
            !$public && $data['status'] === 'published'
            && (
                $classId === null
                || $levelMode === 'unassigned'
            )
        ) {
            throw ValidationException::withMessages([
                'level_mode' =>
                    'Materi terbit harus masuk ke satu level dalam kelas.',
            ]);
        }

        /*
        | Coding hanya untuk SMP dan SMA.
        */

        if (
            $type === 'coding' &&
            !in_array(
                $data['level'],
                ['SMP', 'SMA'],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'level' =>
                    'Praktik Coding Python hanya tersedia untuk SMP dan SMA.',
            ]);
        }

        /*
        | Validasi kelas milik Guru.
        */

        if ($classId !== null) {

            $class = LearningClass::query()
                ->where(
                    'teacher_id',
                    $request->user()->id
                )
                ->where(
                    'join_code',
                    '!=',
                    self::DEMO_CLASS_CODE
                )
                ->findOrFail($classId);

            if (
                $class->level !== 'Umum'
                && $class->level !== $data['level']
            ) {
                throw ValidationException::withMessages([
                    'level' =>
                        'Jenjang materi harus sesuai dengan jenjang kelas.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | SUSUN DATA FLASHCARD
        |--------------------------------------------------------------------------
        */

        if ($type === 'flashcard') {

            $content = [
                'cards' => [],
            ];

            foreach ($data['cards'] as $card) {

                $content['cards'][] = [
                    'label' =>
                        $card['label'] ?? 'Konsep Dasar',

                    'front' =>
                        $card['front'],

                    'front_note' =>
                        $card['front_note'] ?? '',

                    'back' =>
                        $card['back'],

                    'back_note' =>
                        $card['back_note'] ?? '',

                    'icon' =>
                        $card['icon'] ?? 'text',

                    'mascot' =>
                        $card['mascot']
                        ?? 'mascot_dashboard.png',
                ];
            }

        /*
        |--------------------------------------------------------------------------
        | SUSUN DATA CODING PYTHON
        |--------------------------------------------------------------------------
        */

        } elseif ($type === 'coding') {

            $coding = $data['coding'];

            $flowchart =
                $material?->content['coding']['flowchart']
                ?? [
                    'nodes' => [],
                    'edges' => [],
                ];

            if (!empty($coding['flowchart_json'])) {

                $flowchart = $this->normalizeFlowchart(
                    json_decode(
                        $coding['flowchart_json'],
                        true
                    )
                );
            }

            if ($data['status'] === 'published' && empty($flowchart['nodes'])) {
                throw ValidationException::withMessages([
                    'coding.flowchart_json' => 'Susun flowchart terlebih dahulu sebelum menerbitkan materi.',
                ]);
            }

            $content = [
                'coding' => [
                    'instruction' =>
                        $coding['instruction'],

                    'variable' =>
                        $coding['variable'],

                    'condition' =>
                        $coding['condition'],

                    'threshold' =>
                        (int) ($coding['threshold'] ?? 0),

                    'yes_output' =>
                        $coding['yes_output'],

                    'no_output' =>
                        $coding['no_output'],

                    'test_input' =>
                        (int) $coding['test_input'],

                    'flowchart' =>
                        $flowchart,

                    'example_code' =>
                        $coding['example_code']
                        ?? (
                            $material?->content['coding']['example_code']
                            ?? ''
                        ),

                    'starter_code' =>
                        $coding['starter_code']
                        ?? (
                            $material?->content['coding']['starter_code']
                            ?? ''
                        ),

                    'show_example_to_students' =>
                        (bool) (
                            $coding['show_example_to_students']
                            ?? false
                        ),
                ],
            ];

        /*
        |--------------------------------------------------------------------------
        | SUSUN DATA ARTIKEL / FOTO
        |--------------------------------------------------------------------------
        */

        } else {

            $allowedImages = collect(
                $material?->content['blocks'] ?? []
            )
                ->pluck('image')
                ->filter()
                ->all();

            foreach ($data['blocks'] as $index => $block) {

                $existing =
                    $block['existing_image'] ?? null;

                if (
                    $existing
                    && !in_array(
                        $existing,
                        $allowedImages,
                        true
                    )
                ) {
                    throw ValidationException::withMessages([
                        "blocks.$index.existing_image" =>
                            'Referensi gambar tidak valid.',
                    ]);
                }

                if (
                    $type === 'foto'
                    && !$existing
                    && !$request->hasFile(
                        "blocks.$index.image"
                    )
                ) {
                    throw ValidationException::withMessages([
                        "blocks.$index.image" =>
                            'Setiap bagian Foto wajib memiliki gambar.',
                    ]);
                }
            }

            $content = [
                'blocks' => [],
            ];

            foreach ($data['blocks'] as $index => $block) {

                $imagePath =
                    $block['existing_image'] ?? null;

                if (
                    $request->hasFile(
                        "blocks.$index.image"
                    )
                ) {
                    $imagePath = $request
                        ->file("blocks.$index.image")
                        ->store(
                            'learning-materials',
                            'public'
                        );
                }

                $content['blocks'][] = [
                    'heading' =>
                        $block['heading'],

                    'body' =>
                        $block['body'],

                    'caption' =>
                        $block['caption'] ?? '',

                    'image' =>
                        $imagePath,
                ];
            }
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN MODE LEVEL KE CONTENT JSON
        |
        | Berlaku untuk:
        | - Flashcard
        | - Artikel
        | - Foto
        | - Coding Python
        |--------------------------------------------------------------------------
        */

        $content['level_setup'] = array_merge(
            $previousSetup,
            [
                'content_mode' =>
                    $contentMode,

                'evaluation_template' =>
                    $evaluationTemplate,

                'learning_order' =>
                    $contentMode === 'material_evaluation'
                        ? ['material', 'evaluation']
                        : ['material'],
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | SIMPAN MATERI
        |--------------------------------------------------------------------------
        */

        if ($material === null) {

            $material = new LearningMaterial();

            $material->teacher_id =
                $request->user()->id;
        }

        if ($public && $material->exists) {
            $linked = \App\Models\LearningEvaluation::where('public_material_id',$material->id)->first();
            if ($linked && ($contentMode !== 'material_evaluation' || $linked->template !== $evaluationTemplate || $linked->level !== $data['level'])) {
                throw ValidationException::withMessages(['content_mode'=>'Materi sudah memiliki evaluasi publik. Pertahankan jenis evaluasi dan jenjang, atau buat materi baru.']);
            }
        }
        $material->fill([
            'visibility' => $public ? 'public' : 'class',
            'learning_class_id'  => $classId,
            'title' => $data['title'],
            'type' => $type,
            'level' => $data['level'],
            'status' => $public && $contentMode === 'material_evaluation' ? 'draft' : $data['status'],
            'content' => $content,
        ]);

        /*
        |--------------------------------------------------------------------------
        | SIMPAN LEVEL DAN MATERI DALAM TRANSAKSI
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $request,
            $data,
            $classId,
            $levelMode,
            $existingLevel,
            $material
        ) {
            $oldLevelId = $material->exists
                ? $material->learning_level_id
                : null;

            $targetLevelId = null;

            if ($classId !== null) {

                /*
                | Menggunakan level lama.
                */

                if ($levelMode === 'existing') {

                    $targetLevelId =
                        $existingLevel->id;

                /*
                | Membuat level baru.
                */

                } elseif ($levelMode === 'new') {

                    LearningClass::query()
                        ->whereKey($classId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $nextPosition =
                        (int) LearningLevel::query()
                            ->where(
                                'learning_class_id',
                                $classId
                            )
                            ->max('position') + 1;

                    $newLevel = LearningLevel::create([
                        'teacher_id' =>
                            $request->user()->id,

                        'learning_class_id' =>
                            $classId,

                        'position' =>
                            $nextPosition,

                        'title' =>
                            trim(
                                $data['new_level_title'] ?? ''
                            ) ?: $data['title'],

                        'status' => 'draft',
                    ]);

                    $targetLevelId = $newLevel->id;
                }
            }

            /*
            | Hubungkan materi dengan level.
            */

            if ($targetLevelId) {
                $linkedEvaluation = \App\Models\LearningEvaluation::query()
                    ->where('learning_level_id', $targetLevelId)->first();
                $setup = $material->content['level_setup'];
                if ($linkedEvaluation && $setup['content_mode'] === 'material_only') {
                    throw ValidationException::withMessages([
                        'content_mode' => 'Level ini sudah mempunyai evaluasi. Pilih Materi + Evaluasi agar konten lama tidak terhapus.',
                    ]);
                }
                if ($linkedEvaluation && $setup['content_mode'] === 'material_evaluation'
                    && $linkedEvaluation->template !== $setup['evaluation_template']) {
                    throw ValidationException::withMessages([
                        'evaluation_template' => 'Level ini sudah mempunyai evaluasi jenis lain. Gunakan template yang sama atau level lain.',
                    ]);
                }
            }

            $material->learning_level_id =
                $targetLevelId;

            $material->save();

            /*
            | Sinkronkan status level.
            */

            foreach (
                array_unique(
                    array_filter([
                        $oldLevelId,
                        $targetLevelId,
                    ])
                ) as $id
            ) {
                $level = LearningLevel::query()
                    ->whereKey($id)
                    ->first();

                if (!$level) {
                    continue;
                }

                $level->status = LearningMaterial::query()
                    ->where(
                        'learning_level_id',
                        $id
                    )
                    ->where(
                        'status',
                        'published'
                    )
                    ->exists() || \App\Models\LearningEvaluation::query()
                        ->where('learning_level_id', $id)
                        ->where('status', 'published')->exists()
                        ? 'published'
                        : 'draft';

                $level->save();
            }
        });

        if ($public) {
            if ($contentMode === 'material_evaluation') {
                $existing = \App\Models\LearningEvaluation::where('public_material_id',$material->id)->first();
                return redirect()->route($existing ? 'guru.evaluasi.edit' : 'guru.evaluasi.create',
                    ($existing ? ['evaluation'=>$existing->id] : ['template'=>$evaluationTemplate]) + ['source_material_id'=>$material->id])
                    ->with('success','Materi publik tersimpan sebagai draft. Terbitkan bersama evaluasi pada tahap berikutnya.');
            }
            return redirect()->route('guru.materi.edit',$material)->with('success','Materi publik berhasil disimpan.');
        }
        // Setelah materi tersimpan, arahkan ke editor evaluasi yang dipilih Guru.
        if ($contentMode === 'material_evaluation') {
            // Evaluasi harus berada pada kelas dan level yang sama dengan materi.
            // Materi tetap tersimpan sebagai draft jika belum ditempatkan.
            if (!$material->learning_class_id || !$material->learning_level_id) {
                return redirect()
                    ->route('guru.materi.edit', $material)
                    ->with('warning', 'Materi tersimpan. Pilih kelas dan level agar bisa membuat evaluasi pada level yang sama.');
            }

            // Template ini tercantum sebagai pilihan, tetapi editornya belum dibuat.
            if ($evaluationTemplate === 'coding_blocks') {
                return redirect()
                    ->route('guru.materi.edit', $material)
                    ->with('warning', 'Materi tersimpan, tetapi editor Coding Blocks belum tersedia.');
            }

            // Satu level hanya memakai satu evaluasi, jangan membuat duplikat.
            $existingEvaluation = \App\Models\LearningEvaluation::query()
                ->where('teacher_id', $request->user()->id)
                ->where('learning_class_id', $material->learning_class_id)
                ->where('learning_level_id', $material->learning_level_id)
                ->first();

            if ($existingEvaluation) {
                if ($existingEvaluation->template !== $evaluationTemplate) {
                    return redirect()
                        ->route('guru.materi.edit', $material)
                        ->with('warning', 'Level ini sudah berisi evaluasi jenis lain. Ubah evaluasi yang ada terlebih dahulu.');
                }

                return redirect()
                    ->route('guru.evaluasi.edit', ['evaluation' => $existingEvaluation->id, 'source_material_id' => $material->id])
                    ->with('success', 'Materi tersimpan. Silakan lanjut mengedit evaluasi.');
            }

            // Kelas, level, dan jenis materi otomatis dibawa ke editor evaluasi.
            return redirect()
                ->route('guru.evaluasi.create', [
                    'template' => $evaluationTemplate,
                    'class_id' => $material->learning_class_id,
                    'learning_level_id' => $material->learning_level_id,
                    'level' => $material->level,
                    'material_template' => $material->type,
                    'from_material' => 1,
                    'source_material_id' => $material->id,
                ])
                ->with('success', 'Materi tersimpan. Sekarang buat evaluasinya.');
        }

        return redirect()
            ->route('guru.materi.edit', $material)
            ->with('success', 'Materi berhasil disimpan!');
    }

    /*
    |--------------------------------------------------------------------------
    | 8. TAMPILKAN MATERI UNTUK GURU / SISWA
    |--------------------------------------------------------------------------
    */

    public function show(LearningMaterial $material): View
    {
        $user = Auth::user();

        abort_unless($user, 403);

        $isOwner =
            (int) $material->teacher_id
            === (int) $user->id;

        $isStudentInClass =
            $user->role === 'murid'
            && $material->status === 'published'
            && $material->learning_class_id !== null
            && $user->joinedClasses()
                ->where(
                    'learning_classes.id',
                    $material->learning_class_id
                )
                ->exists();

        $isPublic = $user->role === 'murid' && \App\Services\PublicLearning::materialVisible($material);
        abort_unless(
            $isOwner || $isStudentInClass || $isPublic,
            403
        );

        if ($user->role === 'murid' && !$isPublic) {
            abort_unless($isStudentInClass, 403);
            \App\Services\ClassLearningProgress::assertUnlocked($material, $user->id);
        }

        $teacherMaterial = $material;

        $lessonReturnUrl = $isOwner
            ? route('guru.materi.edit', $material)
            : route('murid.peta-level', ['class_id' => $material->learning_class_id]);

        if ($material->visibility === 'public') $lessonReturnUrl = $isOwner ? route('guru.materi.index') : route('murid.mandiri');

        /*
        |--------------------------------------------------------------------------
        | TAMPILAN FLASHCARD
        |--------------------------------------------------------------------------
        */

        if ($material->type === 'flashcard') {

            $items = [];

            foreach (
                $material->content['cards'] ?? []
                as $index => $card
            ) {
                $pairId = $index + 1;

                $items[] = [
                    'id' => $pairId * 2 - 1,
                    'pair_id' => $pairId,
                    'kategori' => 'front',
                    'judul' =>
                        $card['label'] ?: 'Konsep Dasar',
                    'main_materi' =>
                        $card['front_note'] ?? '',
                    'isi_materi' =>
                        $card['front'],
                    'iconKey' =>
                        $card['icon'] ?? 'text',
                    'mascot' =>
                        $card['mascot']
                        ?? 'mascot_dashboard.png',
                ];

                $items[] = [
                    'id' => $pairId * 2,
                    'pair_id' => $pairId,
                    'kategori' => 'back',
                    'judul' => 'Penjelasan Kartu',
                    'main_materi' =>
                        $card['back_note'] ?? '',
                    'isi_materi' =>
                        $card['back'],
                    'iconKey' =>
                        $card['icon'] ?? 'text',
                    'mascot' =>
                        $card['mascot']
                        ?? 'mascot_dashboard.png',
                ];
            }

            $teacherDeck = [
                'levelTitle' => $material->title,
                'items' => $items,
            ];

            return view(
                'materi.flashcard',
                compact(
                    'teacherDeck',
                    'teacherMaterial',
                    'lessonReturnUrl'
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | TAMPILAN CODING
        |--------------------------------------------------------------------------
        */

        if ($material->type === 'coding') {

            $teacherCoding =
                $material->content['coding'] ?? [];

            if (
                !$isOwner
                && empty(
                    $teacherCoding['show_example_to_students']
                )
            ) {
                unset($teacherCoding['example_code']);

                $teacherMaterial = clone $material;

                $safeContent =
                    $teacherMaterial->content ?? [];

                $safeContent['coding'] =
                    $teacherCoding;

                $teacherMaterial->content =
                    $safeContent;
            }

            return view(
                'materi.coding',
                compact(
                    'teacherCoding',
                    'teacherMaterial',
                    'lessonReturnUrl'
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | TAMPILAN ARTIKEL DAN FOTO
        |--------------------------------------------------------------------------
        */

        abort_unless(
            in_array(
                $material->type,
                ['artikel', 'foto'],
                true
            ),
            404
        );

        return view('guru.tampilan-artikel-foto', [
            'material' => $material,
            'teacherMaterial' => $teacherMaterial,
            'lessonReturnUrl' => $lessonReturnUrl,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 9. NORMALISASI FLOWCHART
    |--------------------------------------------------------------------------
    */

    private function normalizeFlowchart(
        mixed $flowchart
    ): array {

        if (
            !is_array($flowchart)
            || !isset(
                $flowchart['nodes'],
                $flowchart['edges']
            )
            || !is_array($flowchart['nodes'])
            || !is_array($flowchart['edges'])
            || !array_is_list($flowchart['nodes'])
            || !array_is_list($flowchart['edges'])
            || count($flowchart['nodes']) > 100
            || count($flowchart['edges']) > 200
        ) {
            throw ValidationException::withMessages([
                'coding.flowchart_json' =>
                    'Struktur flowchart tidak valid atau terlalu besar.',
            ]);
        }

        $types = [
            'start',
            'end',
            'process',
            'input',
            'output',
            'decision',
            'document',
            'subprocess',
            'connector',
        ];

        $nodes = [];
        $nodeIds = [];

        foreach ($flowchart['nodes'] as $node) {

            if (
                !is_array($node)
                || !is_string($node['id'] ?? null)
                || !preg_match(
                    '/^[A-Za-z0-9_-]{1,60}$/',
                    $node['id']
                )
                || isset($nodeIds[$node['id']])
                || !in_array(
                    $node['type'] ?? null,
                    $types,
                    true
                )
                || !is_string(
                    $node['label'] ?? null
                )
                || strlen($node['label']) > 500
                || !is_numeric($node['x'] ?? null)
                || !is_numeric($node['y'] ?? null)
                || (float) $node['x'] < 0
                || (float) $node['x'] > 680
                || (float) $node['y'] < 0
                || (float) $node['y'] > 555
            ) {
                throw ValidationException::withMessages([
                    'coding.flowchart_json' =>
                        'Ada bentuk flowchart dengan data yang tidak valid.',
                ]);
            }

            $nodeIds[$node['id']] = true;

            $nodes[] = [
                'id' => $node['id'],
                'type' => $node['type'],
                'label' => $node['label'],
                'x' => (float) $node['x'],
                'y' => (float) $node['y'],
            ];
        }

        $edges = [];

        foreach ($flowchart['edges'] as $edge) {

            if (
                !is_array($edge)
                || !is_string(
                    $edge['source'] ?? null
                )
                || !is_string(
                    $edge['target'] ?? null
                )
                || !isset(
                    $nodeIds[$edge['source']],
                    $nodeIds[$edge['target']]
                )
                || !is_string(
                    $edge['label'] ?? null
                )
                || strlen($edge['label']) > 100
            ) {
                throw ValidationException::withMessages([
                    'coding.flowchart_json' =>
                        'Ada panah flowchart dengan data yang tidak valid.',
                ]);
            }

            $edges[] = [
                'source' => $edge['source'],
                'target' => $edge['target'],
                'label' => $edge['label'],
            ];
        }

        return [
            'nodes' => $nodes,
            'edges' => $edges,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 10. KEAMANAN KEPEMILIKAN MATERI
    |--------------------------------------------------------------------------
    */

    private function authorizeTeacher(
        LearningMaterial $material
    ): void {
        abort_unless(
            (int) $material->teacher_id
                === (int) Auth::id(),
            403
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 11. AMBIL KELAS MILIK GURU
    |--------------------------------------------------------------------------
    */

    private function teacherClasses()
    {
        return Auth::user()
            ->teachingClasses()
            ->where(
                'join_code',
                '!=',
                self::DEMO_CLASS_CODE
            )
            ->orderBy('name')
            ->get();
    }
}