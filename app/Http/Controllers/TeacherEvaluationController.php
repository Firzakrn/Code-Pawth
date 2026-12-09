<?php

namespace App\Http\Controllers;

use App\Models\LearningClass;
use App\Models\LearningEvaluation;
use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeacherEvaluationController extends Controller
{
    private const DEMO_CLASS_CODE = 'DEMOPWT';

    private const TEMPLATES = [
        'matching',
        'code_choice',
        'flowchart',
        'coding_blocks',
    ];

    private const MATERIAL_TEMPLATES = [
        'flashcard',
        'artikel',
        'foto',
        'coding',
    ];

    private const QUIZ_TYPES = [
        'single_choice',
        'multiple_choice',
        'true_false',
        'essay',
    ];

    private const QUIZ_MASCOTS = [
        'mascot_think.png',
        'mascot_card.png',
        'mascot_happy.png',
        'mascot_run.png',
        'mascot_what.png',
    ];

    private const FLOW_TYPES = [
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

    /*
    |--------------------------------------------------------------------------
    | 1. PILIH FILE EDITOR EVALUASI
    |--------------------------------------------------------------------------
    */

    private function editorView(string $template): string
    {
        return match ($template) {
            'matching' =>
                'guru.studio-konten.evaluasi.mencocokkan-pasangan',

            'code_choice' =>
                'guru.studio-konten.evaluasi.quiz-pilgan',

            'flowchart' =>
                'guru.studio-konten.evaluasi.flowchart',

            default =>
                abort(404, 'Editor evaluasi ini belum dibuat.'),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | 2. HALAMAN BUAT EVALUASI
    |--------------------------------------------------------------------------
    */

    private function sourceMaterial(Request $request): ?LearningMaterial
    {
        $id = $request->input('source_material_id');
        if ($id === null || $id === '') return null;
        abort_unless(is_scalar($id) && ctype_digit((string) $id), 422);

        $material = LearningMaterial::query()
            ->where('teacher_id', $request->user()->id)->findOrFail($id);
        abort_unless($material->visibility === 'public' || ($material->learning_class_id && $material->learning_level_id), 422,
            'Materi harus memiliki kelas dan level.');
        return $material;
    }

    public function create(Request $request, string $template): View
    {
        abort_unless(
            in_array($template, self::TEMPLATES, true),
            404
        );

        $sourceMaterial = $this->sourceMaterial($request);
        if ($sourceMaterial) {
            abort_unless(data_get($sourceMaterial->content, 'level_setup.evaluation_template') === $template, 422);
        }

        return view($this->editorView($template), [
            'sourceMaterial' => $sourceMaterial,
            'evaluation' => null,
            'template' => $template,
            'classes' => $this->teacherClasses(),
            'teacherLevelOptions' => $this->teacherLevelOptions(),
            'selectedClassId' => $request->query('class_id'),
            'selectedLevelId' => $request->query('learning_level_id'),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. SIMPAN EVALUASI BARU
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        return $this->saveEvaluation($request);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. HALAMAN EDIT EVALUASI
    |--------------------------------------------------------------------------
    */

    public function edit(Request $request, LearningEvaluation $evaluation): View
    {
        $this->authorizeTeacher($evaluation);

        if (!$request->filled('source_material_id') && data_get($evaluation->content, 'level_setup.source_material_id')) {
            $linked = LearningMaterial::query()->where('teacher_id', $request->user()->id)
                ->where('learning_level_id', $evaluation->learning_level_id)
                ->where('learning_class_id', $evaluation->learning_class_id)
                ->find(data_get($evaluation->content, 'level_setup.source_material_id'));
            if ($linked && data_get($linked->content, 'level_setup.evaluation_template') === $evaluation->template) {
                $request->merge(['source_material_id' => $linked->id]);
            }
        }
        $sourceMaterial = $this->sourceMaterial($request);
        if ($evaluation->visibility === 'public') abort_unless((int)$evaluation->public_material_id === (int)$sourceMaterial?->id,422);
        if ($sourceMaterial) {
            abort_unless((int) $sourceMaterial->learning_level_id === (int) $evaluation->learning_level_id
                && (int) $sourceMaterial->learning_class_id === (int) $evaluation->learning_class_id
                && data_get($sourceMaterial->content, 'level_setup.evaluation_template') === $evaluation->template, 422);
        }
        return view($this->editorView($evaluation->template), [
            'sourceMaterial' => $sourceMaterial,
            'evaluation' => $evaluation,
            'template' => $evaluation->template,
            'classes' => $this->teacherClasses(),
            'teacherLevelOptions' => $this->teacherLevelOptions(),
            'selectedClassId' => $evaluation->learning_class_id,
            'selectedLevelId' => $evaluation->learning_level_id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. UPDATE EVALUASI
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        LearningEvaluation $evaluation
    ): RedirectResponse {
        $this->authorizeTeacher($evaluation);

        return $this->saveEvaluation($request, $evaluation);
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN PENGERJAAN EVALUASI (BUKAN HALAMAN EDIT)
    |--------------------------------------------------------------------------
    */
    public function show(LearningEvaluation $evaluation): View|RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 403);

        // Guru pemilik boleh mencoba, termasuk evaluasi draft.
        $isOwner = (int) $evaluation->teacher_id === (int) $user->id;

        // Murid hanya boleh mengakses evaluasi terbit di kelas yang diikuti.
        $isStudentInClass = $user->role === 'murid'
            && $evaluation->status === 'published'
            && $evaluation->learning_class_id !== null
            && $user->joinedClasses()
                ->where('learning_classes.id', $evaluation->learning_class_id)
                ->exists();

        $isPublic = $user->role === 'murid' && \App\Services\PublicLearning::evaluationVisible($evaluation);
        abort_unless($isOwner || $isStudentInClass || $isPublic, 403);
        if ($user->role === 'murid' && !$isPublic) {
            abort_unless($isStudentInClass, 403);
            \App\Services\ClassLearningProgress::assertUnlocked($evaluation, $user->id);
        }

        if ($isPublic && $evaluation->public_material_id && !\App\Services\PublicLearning::materialDone($user->id,$evaluation->public_material_id)) {
            return redirect()->route('materi.kelas.show',$evaluation->public_material_id)->with('warning','Selesaikan materi terlebih dahulu.');
        }

        // Materi -> Quiz Pemrograman. Tetap di halaman pengerjaan, bukan editor Guru.
        if ($evaluation->template === 'code_choice') {
            $quizQuestions = array_values(array_filter(
                $evaluation->content['questions'] ?? [],
                fn ($question) => is_array($question)
                    && trim((string) ($question['prompt'] ?? '')) !== ''
            ));
            abort_if(count($quizQuestions) === 0, 422, 'Quiz belum memiliki soal yang lengkap.');

            if ($isStudentInClass || $isPublic) {
                $quizQuestions = array_map(function ($question) {
                    unset($question['correct_answers'], $question['model_answer'], $question['explanation']);
                    return $question;
                }, $quizQuestions);
            }

            $teacherMaterial = $evaluation; // Alias untuk layouts.materi.
            $teacherEvaluation = $evaluation;
            $evaluationReturnUrl = $isOwner
                ? route('guru.peta-level', ['class_id' => $evaluation->learning_class_id])
                : route('murid.peta-level', ['class_id' => $evaluation->learning_class_id]);
            if ($evaluation->visibility === 'public') $evaluationReturnUrl = $isOwner ? route('guru.studio') : route('murid.mandiri');

            return view('materi.evaluasi-quiz-kelas', compact(
                'quizQuestions', 'teacherMaterial', 'teacherEvaluation', 'evaluationReturnUrl'
            ));
        }

        // Evaluasi Flowchart: halaman pengerjaan, bukan editor kunci Guru.
        if ($evaluation->template === 'flowchart') {
            $question = $evaluation->content['questions'][0] ?? null;
            abort_unless(is_array($question) && trim((string) ($question['prompt'] ?? '')) !== '', 422,
                'Evaluasi Flowchart belum memiliki soal yang lengkap.');

            $flowQuestion = [
                'prompt' => (string) $question['prompt'],
                'points' => (int) ($question['points'] ?? 100),
                'sample_input' => (string) ($question['sample_input'] ?? ''),
                'starter_code' => (string) ($question['starter_code'] ?? ''),
            ];
            // Jangan mengirim graph atau kode kunci ke JavaScript.
            $reference = trim(str_replace(["\r\n", "\r"], "\n", (string) ($question['example_code'] ?? '')));
            $flowAnswerDigest = $reference !== '' ? hash('sha256', $reference) : null;
            $teacherMaterial = $evaluation;
            $teacherEvaluation = $evaluation;
            $evaluationReturnUrl = $isOwner
                ? route('guru.peta-level', ['class_id' => $evaluation->learning_class_id])
                : route('murid.peta-level', ['class_id' => $evaluation->learning_class_id]);
            if ($evaluation->visibility === 'public') $evaluationReturnUrl = $isOwner ? route('guru.studio') : route('murid.mandiri');

            return view('materi.evaluasi-flowchart-kelas', compact(
                'flowQuestion', 'flowAnswerDigest', 'teacherMaterial', 'teacherEvaluation', 'evaluationReturnUrl'
            ));
        }

        // Mencocokkan Pasangan tetap menggunakan halaman yang sudah fix.
        abort_unless(
            $evaluation->template === 'matching',
            404,
            'Halaman pengerjaan Coding Blocks belum tersedia.'
        );

        $items = [];
        foreach (($evaluation->content['questions'] ?? []) as $question) {
            $left = trim((string) ($question['left'] ?? ''));
            $right = trim((string) ($question['right'] ?? ''));

            if ($left === '' || $right === '') {
                continue;
            }

            $pairId = intdiv(count($items), 2) + 1;

            $items[] = [
                'id' => $pairId * 2 - 1,
                'pair_id' => $pairId,
                'kategori' => 'front',
                'judul' => 'Domain',
                'main_materi' => '',
                'isi_materi' => $left,
                'iconKey' => 'text',
            ];

            $items[] = [
                'id' => $pairId * 2,
                'pair_id' => $pairId,
                'kategori' => 'back',
                'judul' => 'Kodomain',
                'main_materi' => '',
                'isi_materi' => $right,
                'iconKey' => 'text',
            ];
        }

        abort_if(count($items) < 4, 422, 'Evaluasi perlu minimal dua pasangan yang lengkap.');

        $teacherDeck = [
            'levelTitle' => $evaluation->title,
            'items' => $items,
        ];

        // Kompatibilitas dengan layouts.materi dan materi.evaluasi-mencocokkan.
        $demoDeck = $teacherDeck;
        $teacherMaterial = $evaluation;
        $teacherEvaluation = $evaluation;

        $evaluationReturnUrl = $isOwner
            ? route('guru.peta-level', ['class_id' => $evaluation->learning_class_id])
            : route('murid.peta-level', ['class_id' => $evaluation->learning_class_id]);
            if ($evaluation->visibility === 'public') $evaluationReturnUrl = $isOwner ? route('guru.studio') : route('murid.mandiri');

        return view('materi.evaluasi-mencocokkan', compact(
            'teacherDeck',
            'demoDeck',
            'teacherMaterial',
            'teacherEvaluation',
            'evaluationReturnUrl'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | 6. VALIDASI DAN PENYIMPANAN EVALUASI
    |--------------------------------------------------------------------------
    */

    private function saveEvaluation(
        Request $request,
        ?LearningEvaluation $evaluation = null
    ): RedirectResponse {
        $teacherId = (int) $request->user()->id;
        $sourceMaterial = $this->sourceMaterial($request);
        $public = $sourceMaterial ? $sourceMaterial->visibility === 'public' : $request->input('learning_class_id') === 'public';
        if ($evaluation && ($evaluation->visibility === 'public' || $evaluation->learning_class_id) && $public !== ($evaluation->visibility === 'public')) {
            throw ValidationException::withMessages(['learning_class_id'=>'Target evaluasi yang sudah ditempatkan tidak dapat diubah.']);
        }
        if ($evaluation?->visibility === 'public' && (int)$evaluation->public_material_id !== (int)$sourceMaterial?->id) abort(422,'Materi pendamping tidak dapat diganti.');
        if ($sourceMaterial) {
            // Sumber materi milik guru menentukan penempatan, bukan parameter bebas.
            abort_unless(data_get($sourceMaterial->content, 'level_setup.evaluation_template') === $request->input('template'), 422);
            if ($evaluation) {
                abort_unless((int) $sourceMaterial->learning_level_id === (int) $evaluation->learning_level_id
                    && (int) $sourceMaterial->learning_class_id === (int) $evaluation->learning_class_id, 422);
            }
            $request->merge([
                'content_mode' => 'evaluation_material',
                'material_template' => $sourceMaterial->type,
                'learning_class_id' => $sourceMaterial->learning_class_id,
                'learning_level_id' => $sourceMaterial->learning_level_id,
                'level_mode' => 'existing',
                'level' => $sourceMaterial->level,
            ]);
        }

        if ($public) $request->merge(['public_target'=>'public','learning_class_id'=>null,'learning_level_id'=>null,'level_mode'=>'unassigned']);
        $data = $request->validate([
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'template' => [
                'required',
                Rule::in(self::TEMPLATES),
            ],

            'level' => [
                'required',
                Rule::in(['SD', 'SMP', 'SMA']),
            ],

            'status' => [
                'required',
                Rule::in(['draft', 'published']),
            ],

            'passing_score' => [
                'required',
                'integer',
                'between:0,100',
            ],

            'content_mode' => [
                'required',
                Rule::in([
                    'evaluation_only',
                    'evaluation_material',
                ]),
            ],

            'material_template' => [
                'nullable',
                Rule::in(self::MATERIAL_TEMPLATES),
            ],

            'learning_class_id' => [
                'nullable',
                Rule::requiredIf(!$public && $request->input('status') === 'published'),
                'integer',
                Rule::exists('learning_classes', 'id')
                    ->where('teacher_id', $teacherId)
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
                    ->where('teacher_id', $teacherId),
            ],

            'new_level_title' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | PERIKSA TEMPLATE
        |--------------------------------------------------------------------------
        */

        if ($data['template'] === 'coding_blocks') {
            throw ValidationException::withMessages([
                'template' => 'Editor Coding Blocks belum tersedia.',
            ]);
        }

        if (
            $evaluation &&
            $data['template'] !== $evaluation->template
        ) {
            throw ValidationException::withMessages([
                'template' =>
                    'Jenis evaluasi tidak boleh diganti saat mengedit.',
            ]);
        }

        if (
            $data['template'] === 'flowchart' &&
            $data['level'] === 'SD'
        ) {
            throw ValidationException::withMessages([
                'level' =>
                    'Evaluasi Flowchart tersedia untuk SMP dan SMA.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI SOAL SESUAI TEMPLATE
        |--------------------------------------------------------------------------
        */

        $published = $data['status'] === 'published';

        $questionData = $request->validate(
            $this->questionRules(
                $data['template'],
                $published
            )
        );

        $questions = $this->normalizeQuestions(
            $data['template'],
            array_values($questionData['questions'] ?? []),
            $published
        );

        if ($public) {
            if (!$sourceMaterial && $data['content_mode'] !== 'evaluation_only') {
                throw ValidationException::withMessages(['content_mode'=>'Untuk materi + evaluasi publik, buat materi terlebih dahulu.']);
            }
            if ($data['template'] === 'flowchart' && $published && empty($questions[0]['flowchart_json'])) {
                throw ValidationException::withMessages(['questions'=>'Flowchart publik wajib memiliki diagram acuan.']);
            }
            if ($data['template'] === 'code_choice' && collect($questions)->contains(fn($q)=>($q['type']??'')==='essay')) {
                throw ValidationException::withMessages(['questions'=>'Quiz publik hanya mendukung soal dengan penilaian otomatis, tanpa uraian.']);
            }
            DB::transaction(function () use ($data,$questions,$sourceMaterial,$teacherId,&$evaluation) {
                if ($sourceMaterial) {
                    $source = LearningMaterial::where('teacher_id',$teacherId)->where('visibility','public')->lockForUpdate()->findOrFail($sourceMaterial->id);
                    abort_unless(data_get($source->content,'level_setup.content_mode')==='material_evaluation' && data_get($source->content,'level_setup.evaluation_template')===$data['template'],422);
                    $other=LearningEvaluation::where('public_material_id',$source->id);
                    if ($evaluation) $other->where('id','!=',$evaluation->id);
                    if ($other->exists()) throw ValidationException::withMessages(['title'=>'Materi ini sudah memiliki evaluasi publik. Edit evaluasi tersebut.']);
                    $source->update(['status'=>$data['status']]);
                }
                $evaluation ??= new LearningEvaluation();
                $evaluation->fill(['teacher_id'=>$teacherId,'visibility'=>'public','public_material_id'=>$sourceMaterial?->id,
                    'learning_class_id'=>null,'learning_level_id'=>null,'title'=>$data['title'],'template'=>$data['template'],'level'=>$data['level'],
                    'status'=>$data['status'],'passing_score'=>$data['passing_score'],'content'=>['questions'=>$questions,'level_setup'=>[
                        'content_mode'=>$sourceMaterial?'evaluation_material':'evaluation_only','material_template'=>$sourceMaterial?->type,
                        'source_material_id'=>$sourceMaterial?->id,'learning_order'=>$sourceMaterial?['material','evaluation']:['evaluation']]]]);
                $evaluation->save();
            });
            return redirect()->route('guru.evaluasi.edit',array_filter(['evaluation'=>$evaluation->id,'source_material_id'=>$sourceMaterial?->id]))->with('success','Evaluasi publik berhasil disimpan.');
        }

        /*
        |--------------------------------------------------------------------------
        | EVALUASI SAJA / EVALUASI + MATERI
        |--------------------------------------------------------------------------
        */

        if (
            $data['content_mode'] === 'evaluation_material' &&
            empty($data['material_template'])
        ) {
            throw ValidationException::withMessages([
                'material_template' =>
                    'Pilih materi pendamping terlebih dahulu.',
            ]);
        }

        $materialTemplate =
            $data['content_mode'] === 'evaluation_material'
                ? $data['material_template']
                : null;

        /*
        |--------------------------------------------------------------------------
        | TENTUKAN KELAS DAN LEVEL
        |--------------------------------------------------------------------------
        */

        $classId = $data['learning_class_id'] ?? null;

        $sameClass =
            $evaluation &&
            $classId &&
            (int) $evaluation->learning_class_id === (int) $classId;

        $selectedLevelId =
            $data['learning_level_id']
            ?? (
                $sameClass
                    ? $evaluation->learning_level_id
                    : null
            );

        $levelMode = $data['level_mode']
            ?? ($selectedLevelId ? 'existing' : 'new');

        if (
            $published &&
            (!$classId || $levelMode === 'unassigned')
        ) {
            throw ValidationException::withMessages([
                'level_mode' =>
                    'Evaluasi terbit harus ditempatkan pada kelas dan level.',
            ]);
        }

        if (
            $levelMode === 'existing' &&
            (!$classId || !$selectedLevelId)
        ) {
            throw ValidationException::withMessages([
                'learning_level_id' =>
                    'Pilih level dari kelas tujuan.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PERIKSA KEPEMILIKAN LEVEL
        |--------------------------------------------------------------------------
        */

        $existingLevel = null;

        if ($levelMode === 'existing') {
            $existingLevel = LearningLevel::query()
                ->where('teacher_id', $teacherId)
                ->where('learning_class_id', $classId)
                ->find($selectedLevelId);

            if (!$existingLevel) {
                throw ValidationException::withMessages([
                    'learning_level_id' =>
                        'Level tersebut bukan milik kelas yang dipilih.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PERIKSA KEPEMILIKAN KELAS DAN JENJANG
        |--------------------------------------------------------------------------
        */

        if ($classId) {
            $class = LearningClass::query()
                ->where('teacher_id', $teacherId)
                ->where(
                    'join_code',
                    '!=',
                    self::DEMO_CLASS_CODE
                )
                ->findOrFail($classId);

            if (
                $class->level !== 'Umum' &&
                $class->level !== $data['level']
            ) {
                throw ValidationException::withMessages([
                    'level' =>
                        'Jenjang evaluasi harus sesuai jenjang kelas.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN DATABASE DALAM TRANSAKSI
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $data,
            $questions,
            $teacherId,
            $classId,
            $levelMode,
            $existingLevel,
            $published,
            $materialTemplate,
            $sourceMaterial,
            &$evaluation
        ) {
            $oldLevelId = $evaluation?->learning_level_id;

            $targetLevelId = null;

            /*
            | Gunakan level lama.
            */

            if (
                $classId &&
                $levelMode === 'existing'
            ) {
                $targetLevelId = $existingLevel->id;
            }

            /*
            | Buat level baru.
            */

            elseif (
                $classId &&
                $levelMode === 'new'
            ) {
                LearningClass::query()
                    ->whereKey($classId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $next = (int) LearningLevel::query()
                    ->where('learning_class_id', $classId)
                    ->max('position') + 1;

                $newLevel = LearningLevel::create([
                    'teacher_id' => $teacherId,
                    'learning_class_id' => $classId,
                    'position' => $next,
                    'title' =>
                        trim($data['new_level_title'] ?? '')
                        ?: $data['title'],
                    'status' => 'draft',
                ]);

                $targetLevelId = $newLevel->id;
            }

            /*
            |--------------------------------------------------------------------------
            | PERIKSA MATERI PENDAMPING
            |
            | Guru boleh membuat evaluasi dahulu sebagai Draft.
            | Evaluasi gabungan baru dapat diterbitkan jika
            | materi yang dipilih sudah terbit pada level sama.
            |--------------------------------------------------------------------------
            */

            if ($targetLevelId) {
                LearningLevel::query()->whereKey($targetLevelId)->lockForUpdate()->firstOrFail();
                $duplicate = LearningEvaluation::query()->where('learning_level_id', $targetLevelId);
                if ($evaluation?->exists) $duplicate->where('id', '!=', $evaluation->id);
                if ($duplicate->exists()) {
                    throw ValidationException::withMessages(['learning_level_id' => 'Level ini sudah memiliki evaluasi. Edit evaluasi tersebut.']);
                }
            }

            if ($sourceMaterial) {
                $sourceMaterial = LearningMaterial::query()->where('teacher_id', $teacherId)
                    ->lockForUpdate()->findOrFail($sourceMaterial->id);
                abort_unless((int) $sourceMaterial->learning_level_id === (int) $targetLevelId
                    && (int) $sourceMaterial->learning_class_id === (int) $classId
                    && data_get($sourceMaterial->content, 'level_setup.evaluation_template') === $data['template'], 422);
                // Guru memilih Terbitkan ke Kelas pada tahap terakhir: terbitkan pasangan sekaligus.
                if ($published && $sourceMaterial->status !== 'published') {
                    $sourceMaterial->update(['status' => 'published']);
                }
            }

            if (
                $published &&
                $data['content_mode'] === 'evaluation_material'
            ) {
                $hasMaterial =
                    $targetLevelId &&
                    LearningMaterial::query()
                        ->where(
                            'learning_level_id',
                            $targetLevelId
                        )
                        ->where('teacher_id', $teacherId)
                        ->where('type', $materialTemplate)
                        ->where('status', 'published')
                        ->exists();

                if (!$hasMaterial) {
                    throw ValidationException::withMessages([
                        'status' =>
                            'Materi pendamping belum terbit di level ini. '
                            . 'Simpan sebagai Draft dahulu.',
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | URUTAN TETAP MATERI -> EVALUASI
            |--------------------------------------------------------------------------
            */

            $hasAnyMaterial =
                $targetLevelId &&
                LearningMaterial::query()
                    ->where('learning_level_id', $targetLevelId)
                    ->exists();

            $learningOrder =
                (
                    $data['content_mode'] === 'evaluation_material' ||
                    $hasAnyMaterial
                )
                    ? ['material', 'evaluation']
                    : ['evaluation'];

            /*
            |--------------------------------------------------------------------------
            | SIMPAN EVALUASI DAN KUNCI JAWABAN
            |--------------------------------------------------------------------------
            */

            $evaluation ??= new LearningEvaluation();

            $oldContent = $evaluation->content ?? [];

            $evaluation->fill([
                'teacher_id' => $teacherId,
                'learning_class_id' => $classId,
                'learning_level_id' => $targetLevelId,
                'title' => $data['title'],
                'template' => $data['template'],
                'level' => $data['level'],
                'status' => $data['status'],
                'passing_score' => (int) $data['passing_score'],

                'content' => array_merge($oldContent, [
                    'questions' => $questions,

                    'level_setup' => [
                        'content_mode' => $data['content_mode'],
                        'material_template' => $materialTemplate,
                        'source_material_id' => $sourceMaterial?->id,
                        'learning_order' => $learningOrder,
                    ],
                ]),
            ]);

            $evaluation->save();

            /*
            |--------------------------------------------------------------------------
            | SINKRONKAN STATUS LEVEL
            |--------------------------------------------------------------------------
            */

            foreach (
                array_unique(
                    array_filter([
                        $oldLevelId,
                        $targetLevelId,
                    ])
                ) as $id
            ) {
                $level = LearningLevel::query()->find($id);

                if (!$level) {
                    continue;
                }

                $hasMaterial = LearningMaterial::query()
                    ->where('learning_level_id', $id)
                    ->where('status', 'published')
                    ->exists();

                $hasEvaluation = LearningEvaluation::query()
                    ->where('learning_level_id', $id)
                    ->where('status', 'published')
                    ->exists();

                $level->status =
                    ($hasMaterial || $hasEvaluation)
                        ? 'published'
                        : 'draft';

                $level->save();
            }
        });

        return redirect()
            ->route('guru.evaluasi.edit', array_filter([
                'evaluation' => $evaluation->id,
                'source_material_id' => $sourceMaterial?->id,
            ]))
            ->with(
                'success',
                'Evaluasi beserta soal, kunci, dan level berhasil disimpan.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | 7. ATURAN VALIDASI KHUSUS SETIAP TEMPLATE
    |--------------------------------------------------------------------------
    */

    private function questionRules(
        string $template,
        bool $published
    ): array {
        $rules = [
            'questions' => [
                $published ? 'required' : 'nullable',
                'array',
                'max:50',
            ],

            'questions.*' => [
                'required',
                'array',
            ],
        ];

        /*
        | A. MENCOCOKKAN PASANGAN
        */

        if ($template === 'matching') {
            $rules['questions.*.left'] = [
                $published ? 'required' : 'nullable',
                'string',
                'max:500',
            ];

            $rules['questions.*.right'] = [
                $published ? 'required' : 'nullable',
                'string',
                'max:500',
            ];
        }

        /*
        | B. QUIZ PEMROGRAMAN
        */

        elseif ($template === 'code_choice') {
            $rules += [
                'questions.*.type' => [
                    $published ? 'required' : 'nullable',
                    Rule::in(self::QUIZ_TYPES),
                ],

                'questions.*.prompt' => [
                    $published ? 'required' : 'nullable',
                    'string',
                    'max:3000',
                ],

                'questions.*.points' => [
                    $published ? 'required' : 'nullable',
                    'integer',
                    'between:1,100',
                ],

                'questions.*.mascot' => [
                    'nullable',
                    Rule::in(self::QUIZ_MASCOTS),
                ],

                'questions.*.explanation' => [
                    'nullable',
                    'string',
                    'max:3000',
                ],

                'questions.*.model_answer' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],

                'questions.*.options' => [
                    'nullable',
                    'array',
                    'max:4',
                ],

                'questions.*.options.*' => [
                    'nullable',
                    'string',
                    'max:500',
                ],

                'questions.*.correct_answers' => [
                    'nullable',
                    'array',
                    'max:4',
                ],

                'questions.*.correct_answers.*' => [
                    Rule::in(['0', '1', '2', '3']),
                ],
            ];
        }

        /*
        | C. EVALUASI FLOWCHART
        */

        elseif ($template === 'flowchart') {
            $rules += [
                'questions.*.type' => [
                    'required',
                    Rule::in(['flowchart']),
                ],

                'questions.*.prompt' => [
                    $published ? 'required' : 'nullable',
                    'string',
                    'max:3000',
                ],

                'questions.*.points' => [
                    $published ? 'required' : 'nullable',
                    'integer',
                    'between:1,100',
                ],

                'questions.*.sample_input' => [
                    'nullable',
                    'string',
                    'max:250',
                ],

                'questions.*.flowchart_json' => [
                    $published ? 'required' : 'nullable',
                    'string',
                    'json',
                    'max:50000',
                ],

                'questions.*.example_code' => [
                    'nullable',
                    'string',
                    'max:30000',
                ],

                'questions.*.starter_code' => [
                    'nullable',
                    'string',
                    'max:30000',
                ],
            ];
        }

        return $rules;
    }

    /*
    |--------------------------------------------------------------------------
    | 8. RAPATKAN FORMAT SOAL SEBELUM MASUK DATABASE
    |--------------------------------------------------------------------------
    */

    private function normalizeQuestions(
        string $template,
        array $questions,
        bool $published
    ): array {

        /*
        | A. MENCOCOKKAN PASANGAN
        */

        if ($template === 'matching') {
            if ($published && count($questions) < 2) {
                throw ValidationException::withMessages([
                    'questions' => 'Isi minimal dua pasangan.',
                ]);
            }

            return array_map(
                fn (array $q) => [
                    'left' => trim(
                        (string) ($q['left'] ?? '')
                    ),

                    'right' => trim(
                        (string) ($q['right'] ?? '')
                    ),
                ],
                $questions
            );
        }

        /*
        | B. QUIZ PEMROGRAMAN
        */

        if ($template === 'code_choice') {
            $result = [];

            foreach ($questions as $i => $q) {
                $type = $q['type'] ?? 'single_choice';

                $choices = array_values(
                    $q['options'] ?? []
                );

                $keys = array_values(
                    array_unique(
                        array_map(
                            'strval',
                            $q['correct_answers'] ?? []
                        )
                    )
                );

                $options =
                    $type === 'true_false'
                        ? ['Benar', 'Salah']
                        : (
                            $type === 'essay'
                                ? []
                                : $choices
                        );

                if ($published) {
                    $n = $i + 1;

                    /*
                    | Pilihan A-D wajib lengkap.
                    */

                    if (
                        in_array(
                            $type,
                            ['single_choice', 'multiple_choice'],
                            true
                        ) &&
                        (
                            count($choices) !== 4 ||
                            count(
                                array_filter(
                                    $choices,
                                    fn ($v) =>
                                        trim((string) $v) !== ''
                                )
                            ) !== 4
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'questions' =>
                                "Soal {$n}: isi semua pilihan A–D.",
                        ]);
                    }

                    /*
                    | Pilihan ganda biasa dan Benar/Salah
                    | harus memiliki satu jawaban benar.
                    */

                    if (
                        in_array(
                            $type,
                            ['single_choice', 'true_false'],
                            true
                        ) &&
                        count($keys) !== 1
                    ) {
                        throw ValidationException::withMessages([
                            'questions' =>
                                "Soal {$n}: pilih tepat satu jawaban benar.",
                        ]);
                    }

                    /*
                    | Pilihan lebih dari satu harus
                    | memiliki minimal dua kunci.
                    */

                    if (
                        $type === 'multiple_choice' &&
                        count($keys) < 2
                    ) {
                        throw ValidationException::withMessages([
                            'questions' =>
                                "Soal {$n}: centang minimal dua jawaban benar.",
                        ]);
                    }

                    /*
                    | Benar/Salah hanya boleh 0 atau 1.
                    */

                    if (
                        $type === 'true_false' &&
                        !in_array(
                            $keys[0] ?? null,
                            ['0', '1'],
                            true
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'questions' =>
                                "Soal {$n}: kunci harus Benar atau Salah.",
                        ]);
                    }

                    /*
                    | Uraian harus memiliki pedoman koreksi.
                    */

                    if (
                        $type === 'essay' &&
                        !trim(
                            (string) ($q['model_answer'] ?? '')
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'questions' =>
                                "Soal {$n}: isi pedoman koreksi uraian.",
                        ]);
                    }
                }

                $result[] = [
                    'type' => $type,

                    'prompt' => trim(
                        (string) ($q['prompt'] ?? '')
                    ),

                    'options' => $options,

                    'correct_answers' =>
                        $type === 'essay' ? [] : $keys,

                    'model_answer' =>
                        (string) ($q['model_answer'] ?? ''),

                    'explanation' =>
                        (string) ($q['explanation'] ?? ''),

                    'mascot' =>
                        $q['mascot'] ?? 'mascot_think.png',

                    'points' =>
                        (int) ($q['points'] ?? 10),
                ];
            }

            return $result;
        }

        /*
        | C. EVALUASI FLOWCHART
        */

        if (
            $published &&
            count($questions) !== 1
        ) {
            throw ValidationException::withMessages([
                'questions' =>
                    'Evaluasi Flowchart harus berisi tepat satu soal.',
            ]);
        }

        $result = [];

        foreach ($questions as $q) {
            $graph = (string) (
                $q['flowchart_json'] ?? ''
            );

            /*
            | Validasi diagram saat diterbitkan.
            */

            if ($published && $graph !== '') {
                $this->checkPublishedFlowchart($graph);
            }

            if (
                $published &&
                !trim(
                    (string) ($q['example_code'] ?? '')
                )
            ) {
                throw ValidationException::withMessages([
                    'questions' =>
                        'Kode Python otomatis belum terbentuk. '
                        . 'Periksa flowchart Guru.',
                ]);
            }

            $result[] = [
                'type' => 'flowchart',

                'prompt' => trim(
                    (string) ($q['prompt'] ?? '')
                ),

                'points' =>
                    (int) ($q['points'] ?? 100),

                'sample_input' =>
                    (string) ($q['sample_input'] ?? ''),

                'flowchart_json' => $graph,

                'example_code' =>
                    (string) ($q['example_code'] ?? ''),

                'starter_code' =>
                    (string) ($q['starter_code'] ?? ''),
            ];
        }

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | 9. VALIDASI KUNCI FLOWCHART GURU
    |--------------------------------------------------------------------------
    */

    private function checkPublishedFlowchart(string $json): void
    {
        $graph = json_decode($json, true);

        if (
            !is_array($graph) ||
            !is_array($graph['nodes'] ?? null) ||
            !is_array($graph['edges'] ?? null) ||
            !array_is_list($graph['nodes']) ||
            !array_is_list($graph['edges']) ||
            count($graph['nodes']) > 100 ||
            count($graph['edges']) > 200
        ) {
            throw ValidationException::withMessages([
                'questions' =>
                    'Struktur diagram Flowchart tidak valid.',
            ]);
        }

        $ids = [];
        $starts = [];
        $ends = [];

        /*
        | Periksa bentuk dan posisi.
        */

        foreach ($graph['nodes'] as $node) {
            if (
                !is_array($node) ||
                !is_string($node['id'] ?? null) ||
                !preg_match(
                    '/^[A-Za-z0-9_-]{1,60}$/',
                    $node['id']
                ) ||
                isset($ids[$node['id']]) ||
                !in_array(
                    $node['type'] ?? null,
                    self::FLOW_TYPES,
                    true
                ) ||
                !is_string($node['label'] ?? null) ||
                strlen($node['label']) > 2000 ||
                !is_numeric($node['x'] ?? null) ||
                !is_numeric($node['y'] ?? null) ||
                (float) $node['x'] < 0 ||
                (float) $node['x'] > 680 ||
                (float) $node['y'] < 0 ||
                (float) $node['y'] > 555
            ) {
                throw ValidationException::withMessages([
                    'questions' =>
                        'Ada bentuk atau posisi Flowchart yang tidak valid.',
                ]);
            }

            $ids[$node['id']] = true;

            if ($node['type'] === 'start') {
                $starts[] = $node['id'];
            }

            if ($node['type'] === 'end') {
                $ends[] = $node['id'];
            }
        }

        /*
        | Wajib ada satu Mulai dan satu Selesai.
        */

        if (
            count($starts) !== 1 ||
            count($ends) !== 1
        ) {
            throw ValidationException::withMessages([
                'questions' =>
                    'Flowchart harus memiliki satu Mulai dan satu Selesai.',
            ]);
        }

        /*
        | Periksa hubungan panah.
        */

        $out = [];

        foreach ($graph['edges'] as $edge) {
            if (
                !is_array($edge) ||
                !is_string($edge['source'] ?? null) ||
                !is_string($edge['target'] ?? null) ||
                !isset(
                    $ids[$edge['source']],
                    $ids[$edge['target']]
                ) ||
                !is_string($edge['label'] ?? null) ||
                strlen($edge['label']) > 400
            ) {
                throw ValidationException::withMessages([
                    'questions' =>
                        'Ada panah Flowchart yang tidak valid.',
                ]);
            }

            $out[$edge['source']][] = $edge['target'];
        }

        /*
        | Pastikan Mulai terhubung sampai Selesai.
        */

        $stack = [$starts[0]];
        $visited = [];

        while ($stack) {
            $id = array_pop($stack);

            if (isset($visited[$id])) {
                continue;
            }

            $visited[$id] = true;

            foreach ($out[$id] ?? [] as $next) {
                $stack[] = $next;
            }
        }

        if (!isset($visited[$ends[0]])) {
            throw ValidationException::withMessages([
                'questions' =>
                    'Hubungkan panah dari Mulai hingga Selesai.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 10. KEAMANAN KEPEMILIKAN GURU
    |--------------------------------------------------------------------------
    */

    private function authorizeTeacher(
        LearningEvaluation $evaluation
    ): void {
        abort_unless(
            (int) $evaluation->teacher_id === (int) Auth::id(),
            403
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 11. AMBIL KELAS GURU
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

    /*
    |--------------------------------------------------------------------------
    | 12. AMBIL LEVEL GURU
    |--------------------------------------------------------------------------
    */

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
}