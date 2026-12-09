<?php

namespace App\Http\Controllers;

use App\Models\LearningEvaluation;
use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeacherLevelController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, ['guru', 'murid'], true), 403);
        $isStudentMap = $user->role === 'murid';

        // Relasi anggota kelas membatasi daftar kelas yang boleh dibuka murid.
        $classQuery = $isStudentMap ? $user->joinedClasses() : $user->teachingClasses();
        $teacherClasses = $classQuery
            ->where('join_code', '!=', 'DEMOPWT')
            ->orderBy('learning_classes.name')
            ->with('teacher:id,name')
            ->get(['learning_classes.id', 'learning_classes.teacher_id', 'learning_classes.name', 'learning_classes.level', 'learning_classes.join_code']);

        $requestedClassId = $request->query('class_id');

        if (
            $requestedClassId !== null &&
            (!is_scalar($requestedClassId) ||
             !ctype_digit((string) $requestedClassId))
        ) {
            abort(404);
        }

        $selectedClass = $requestedClassId !== null
            ? $teacherClasses->firstWhere('id', (int) $requestedClassId)
            : $teacherClasses->first();

        if ($requestedClassId !== null && !$selectedClass) {
            abort(404);
        }

        $teacherLevels = [];

        if ($selectedClass) {
            $classId = $selectedClass->id;

            // Semua level kelas milik Guru.
            $levels = LearningLevel::query()
                ->where('teacher_id', $selectedClass->teacher_id)
                ->where('learning_class_id', $classId)
                ->orderBy('position')
                ->get();

            // Materi yang sudah diterbitkan.
            $materialsByLevel = LearningMaterial::query()
                ->where('teacher_id', $selectedClass->teacher_id)
                ->where('learning_class_id', $classId)
                ->where('status', 'published')
                ->whereNotNull('learning_level_id')
                ->orderBy('id')
                ->get()
                ->groupBy('learning_level_id');

            // Evaluasi yang sudah diterbitkan.
            $evaluationsByLevel = LearningEvaluation::query()
                ->where('teacher_id', $selectedClass->teacher_id)
                ->where('learning_class_id', $classId)
                ->where('status', 'published')
                ->whereNotNull('learning_level_id')
                ->orderBy('id')
                ->get()
                ->groupBy('learning_level_id');

            $previousLevelsPassed = true;
            foreach ($levels as $level) {
                $materials = $materialsByLevel->get(
                    $level->id, collect()
                );

                $evaluations = $evaluationsByLevel->get(
                    $level->id, collect()
                );

                // Level Draft tanpa konten terbit tidak ditampilkan.
                if ($materials->isEmpty() && $evaluations->isEmpty()) {
                    continue;
                }

                $material = $materials->first();
                $evaluation = $evaluations->first();
                $topics = [];

                // Urutan selalu Materi terlebih dahulu.
                foreach ($materials as $item) {
                    $topics[] = 'Materi: ' . $item->title;
                }

                // Kemudian Evaluasi.
                foreach ($evaluations as $item) {
                    $topics[] = 'Evaluasi: ' . $item->title;
                }

                if ($material && $evaluation) {
                    $language = 'Materi + Evaluasi';
                    $description = 'Pelajari materi terlebih dahulu, kemudian kerjakan evaluasi.';
                    $kind = 'both';

                } elseif ($material) {
                    $language = match ($material->type) {
                        'flashcard' => 'Flashcard Interaktif',
                        'artikel', 'foto' => 'Penjelasan dengan Gambar',
                        'coding' => 'Praktik Coding Python',
                        default => 'Materi Guru',
                    };

                    $description = (string) (
                        $material->content['coding']['instruction']
                        ?? 'Materi pembelajaran yang telah diterbitkan Guru.'
                    );

                    $kind = 'material';

                } else {
                    $language = match ($evaluation->template) {
                        'matching' => 'Mencocokkan Pasangan',
                        'code_choice' => 'Quiz Pemrograman',
                        'flowchart' => 'Evaluasi Flowchart',
                        'coding_blocks' => 'Coding Blocks',
                        default => 'Evaluasi Guru',
                    };

                    $description = 'Level ini berisi evaluasi yang diterbitkan Guru.';
                    $kind = 'evaluation';
                }

                // Pratinjau Guru.
                // Evaluasi saja diarahkan ke editor sampai
                // halaman pengerjaan siswa dibuat.
                
                $url = $material
                    ? route('materi.kelas.show', [
                        'material' => $material->id
                    ])
                    : (
                        in_array($evaluation->template, ['matching', 'code_choice', 'flowchart'], true)
                            ? route('evaluasi.kelas.show', [
                                'evaluation' => $evaluation->id
                            ])
                            : ($isStudentMap ? null : route('guru.evaluasi.edit', [
                                'evaluation' => $evaluation->id
                            ]))
                    );


                $state = $isStudentMap ? \App\Services\ClassLearningProgress::state($materials, $evaluations, $user->id) : ['completed'=>false,'stars'=>0,'progress'=>0,'score'=>null];
                if ($isStudentMap && !$state['completed'] && $url !== null) $url = \App\Services\ClassLearningProgress::nextUrl($level, $user->id);
                $locked = $isStudentMap && !$previousLevelsPassed;
                if ($locked) $url = null;
                if ($isStudentMap && $state['stars'] < 2) $previousLevelsPassed = false;
                $teacherLevels[] = [
                    'locked' => $locked,
                    'completed' => $state['completed'], 'stars' => $state['stars'], 'progress' => $state['progress'], 'score' => $state['score'],
                    'id' => (int) $level->position,
                    'level_id' => $level->id,
                    'material_id' => $material?->id,
                    'evaluation_id' => $evaluation?->id,
                    'kind' => $kind,
                    'title' => $level->title,
                    'language' => $language,
                    'description' => Str::limit($description, 280),
                    'topics' => array_slice($topics, 0, 12),
                    'url' => $url,
                    'available' => $url !== null,
                    
                    'cta_label' => $material
                        ? 'Lihat Materi Level ' . $level->position
                        : (
                            in_array($evaluation->template, ['matching', 'code_choice', 'flowchart'], true)
                                ? 'Kerjakan Evaluasi Level ' . $level->position
                                : 'Lihat Evaluasi Level ' . $level->position
                        ),
                ];
            }
        }

        return view('guru.peta-level-guru', compact(
            'teacherClasses',
            'selectedClass',
            'teacherLevels',
            'isStudentMap'
        ));
    }
}