<?php

namespace App\Services;

use App\Models\LearningClass;
use App\Models\LearningEvaluation;
use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use App\Models\StudentLevelProgress;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentProfileStats
{
    public const DEMO_CLASS_CODE = 'DEMOPWT';

    public const STARS_PER_LEVEL = 6;

    /**
     * Hitung capaian belajar riil murid dari tabel yang sudah ada tanpa menambah tabel baru.
     */
    public static function forStudent(User $user): array
    {
        $demoLevelKeys = [];
        foreach (config('codepawth_free_decks', []) as $key => $deck) {
            if (preg_match('/^(SD|SMP|SMA)-(\d+)$/', (string) $key, $matches) && !empty($deck['items'])) {
                $demoLevelKeys[$matches[1] . '-' . (int) $matches[2]] = true;
            }
        }

        $demoClass = LearningClass::query()
            ->where('join_code', self::DEMO_CLASS_CODE)
            ->first();

        if ($demoClass) {
            $demoMaterials = LearningMaterial::query()
                ->where('learning_class_id', $demoClass->id)
                ->where('status', 'published')
                ->where('type', 'flashcard')
                ->get(['level', 'content']);

            foreach ($demoMaterials as $material) {
                $jenjang = strtoupper((string) $material->level);
                $levelId = (int) ($material->content['level_id'] ?? 0);
                if (in_array($jenjang, ['SD', 'SMP', 'SMA'], true) && $levelId >= 1) {
                    $demoLevelKeys[$jenjang . '-' . $levelId] = true;
                }
            }
        }

        $demoTotalLevels = count($demoLevelKeys);
        $demoMaxStars = $demoTotalLevels * 3;

        $progressRows = StudentLevelProgress::query()
            ->where('user_id', $user->id)
            ->get(['class_code', 'jenjang', 'level_id', 'score', 'stars']);

        $demoRows = $progressRows->where('class_code', self::DEMO_CLASS_CODE);
        $demoEarnedStars = (int) $demoRows->sum('stars');
        $demoCompletedLevels = $demoRows
            ->filter(static fn (StudentLevelProgress $row): bool => (int) $row->stars > 0 || (int) $row->score >= 80)
            ->unique(static fn (StudentLevelProgress $row): string => strtoupper((string) $row->jenjang) . '-' . (int) $row->level_id)
            ->count();

        $otherProgressRows = $progressRows->where('class_code', '!=', self::DEMO_CLASS_CODE);
        $otherEarnedStars = (int) $otherProgressRows->sum('stars');
        $otherMaxStars = $otherProgressRows->count() * 3;

        $joinedClasses = $user->joinedClasses()
            ->with('teacher:id,name')
            ->get();

        $classCards = [];
        $teacherClassesEarnedStars = 0;
        $teacherClassesMaxStars = 0;

        foreach ($joinedClasses as $cls) {
            if ($cls->join_code === self::DEMO_CLASS_CODE) {
                $percent = $demoTotalLevels > 0
                    ? min(100, (int) round(($demoCompletedLevels / $demoTotalLevels) * 100))
                    : 0;

                $classCards[] = [
                    'class' => $cls,
                    'is_demo' => true,
                    'completed_levels' => $demoCompletedLevels,
                    'total_levels' => $demoTotalLevels,
                    'earned_stars' => $demoEarnedStars,
                    'max_stars' => $demoMaxStars,
                    'percent' => $percent,
                ];
                continue;
            }

            $levels = LearningLevel::query()
                ->where('teacher_id', $cls->teacher_id)
                ->where('learning_class_id', $cls->id)
                ->orderBy('position')
                ->get();

            $materialsByLevel = LearningMaterial::query()
                ->where('teacher_id', $cls->teacher_id)
                ->where('learning_class_id', $cls->id)
                ->where('status', 'published')
                ->whereNotNull('learning_level_id')
                ->orderBy('id')
                ->get()
                ->groupBy('learning_level_id');

            $evaluationsByLevel = LearningEvaluation::query()
                ->where('teacher_id', $cls->teacher_id)
                ->where('learning_class_id', $cls->id)
                ->where('status', 'published')
                ->whereNotNull('learning_level_id')
                ->orderBy('id')
                ->get()
                ->groupBy('learning_level_id');

            $totalLevels = 0;
            $completedLevels = 0;
            $earnedStars = 0;

            foreach ($levels as $level) {
                $materials = $materialsByLevel->get($level->id, collect());
                $evaluations = $evaluationsByLevel->get($level->id, collect());

                if ($materials->isEmpty() && $evaluations->isEmpty()) {
                    continue;
                }

                $totalLevels++;
                $state = ClassLearningProgress::state($materials, $evaluations, (int) $user->id);
                $earnedStars += (int) $state['stars'];

                if ($state['completed']) {
                    $completedLevels++;
                }
            }

            $maxStars = $totalLevels * 3;
            $percent = $totalLevels > 0
                ? min(100, (int) round(($completedLevels / $totalLevels) * 100))
                : 0;

            $teacherClassesEarnedStars += $earnedStars;
            $teacherClassesMaxStars += $maxStars;

            $classCards[] = [
                'class' => $cls,
                'is_demo' => false,
                'completed_levels' => $completedLevels,
                'total_levels' => $totalLevels,
                'earned_stars' => $earnedStars,
                'max_stars' => $maxStars,
                'percent' => $percent,
            ];
        }

        // Hitung bintang dari aktivitas belajar publik yang dikerjakan murid (jika ada).
        $publicEarnedStars = 0;
        $publicMaxStars = 0;

        $publicBestScores = DB::table('public_evaluation_attempts')
            ->where('user_id', $user->id)
            ->select('learning_evaluation_id', DB::raw('MAX(score) as best_score'))
            ->groupBy('learning_evaluation_id')
            ->pluck('best_score', 'learning_evaluation_id');

        if ($publicBestScores->isNotEmpty()) {
            $publicEvaluations = LearningEvaluation::query()
                ->whereIn('id', $publicBestScores->keys())
                ->get(['id', 'passing_score'])
                ->keyBy('id');

            foreach ($publicBestScores as $evalId => $bestScore) {
                $evaluation = $publicEvaluations->get($evalId);
                if (!$evaluation) {
                    continue;
                }
                $publicEarnedStars += PublicLearning::stars((int) $bestScore, (int) $evaluation->passing_score);
                $publicMaxStars += 3;
            }
        }

        $completedPublicMaterialIds = DB::table('public_material_completions')
            ->where('user_id', $user->id)
            ->pluck('learning_material_id');

        if ($completedPublicMaterialIds->isNotEmpty()) {
            $standaloneMaterialsCount = LearningMaterial::query()
                ->whereIn('id', $completedPublicMaterialIds)
                ->where('visibility', 'public')
                ->whereDoesntHave('learningClass')
                ->get(['id', 'teacher_id', 'content'])
                ->filter(static fn (LearningMaterial $material): bool => PublicLearning::linkedEvaluation($material) === null)
                ->count();

            $publicEarnedStars += $standaloneMaterialsCount * 3;
            $publicMaxStars += $standaloneMaterialsCount * 3;
        }

        $totalStars = $demoEarnedStars + $teacherClassesEarnedStars + $publicEarnedStars + $otherEarnedStars;
        $maxStars = max(
            $totalStars,
            $demoMaxStars + $teacherClassesMaxStars + $publicMaxStars + $otherMaxStars
        );

        // Level dihitung langsung dari akumulasi Total Bintang agar tidak turun saat murid bergabung ke kelas baru.
        $studentLevel = intdiv($totalStars, self::STARS_PER_LEVEL) + 1;
        $starsInLevel = $totalStars % self::STARS_PER_LEVEL;
        $starsToNextLevel = self::STARS_PER_LEVEL - $starsInLevel;
        $levelProgressPercent = (int) round(($starsInLevel / self::STARS_PER_LEVEL) * 100);

        $rankLabel = match (true) {
            $studentLevel >= 7 => 'Master CodePawth',
            $studentLevel >= 5 => 'Arsitek Kode',
            $studentLevel >= 3 => 'Perakit Algoritma',
            $studentLevel >= 2 => 'Penjelajah Logika',
            default => 'Pemula Kode',
        };

        $demoPercent = $demoTotalLevels > 0
            ? min(100, (int) round(($demoCompletedLevels / $demoTotalLevels) * 100))
            : 0;

        return [
            'total_stars' => $totalStars,
            'max_stars' => $maxStars,
            'student_level' => $studentLevel,
            'rank_label' => $rankLabel,
            'stars_per_level' => self::STARS_PER_LEVEL,
            'stars_in_level' => $starsInLevel,
            'stars_to_next_level' => $starsToNextLevel,
            'level_progress_percent' => $levelProgressPercent,
            'demo_completed_levels' => $demoCompletedLevels,
            'demo_total_levels' => $demoTotalLevels,
            'demo_percent' => $demoPercent,
            'demo_earned_stars' => $demoEarnedStars,
            'demo_max_stars' => $demoMaxStars,
            'joined_classes' => $joinedClasses,
            'class_cards' => $classCards,
        ];
    }
}
