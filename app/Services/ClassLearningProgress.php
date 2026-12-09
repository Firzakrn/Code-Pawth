<?php
namespace App\Services;

use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use App\Models\LearningEvaluation;
use Illuminate\Support\Facades\DB;

class ClassLearningProgress
{
    public static function contents(LearningLevel $level): array
    {
        $filter = ['learning_level_id'=>$level->id, 'learning_class_id'=>$level->learning_class_id, 'teacher_id'=>$level->teacher_id, 'status'=>'published'];
        return [LearningMaterial::where($filter)->orderBy('id')->get(), LearningEvaluation::where($filter)->orderBy('id')->get()];
    }

    public static function state($materials, $evaluations, int $userId): array
    {
        $done = DB::table('class_material_completions')->where('user_id',$userId)->whereIn('learning_material_id',$materials->pluck('id'))->pluck('learning_material_id');
        $attempts = DB::table('class_evaluation_attempts')->where('user_id',$userId)->whereIn('learning_evaluation_id',$evaluations->pluck('id'))->get();
        $graded = $attempts->where('status','graded');
        $passed = $graded->where('passed',true)->pluck('learning_evaluation_id')->unique();
        $total = $materials->count()+$evaluations->count();
        $finished = $done->count()+$passed->count();
        $complete = $total>0 && $finished===$total;
        $best = $graded->groupBy('learning_evaluation_id')->map(fn($rows)=>$rows->max('score'));
        // Dua bintang menandakan seluruh tahapan selesai dan semua evaluasi lulus.
        // Tiga bintang untuk materi saja atau seluruh evaluasi bernilai sempurna.
        $perfect = $evaluations->isEmpty() || $evaluations->every(fn($evaluation) => (int) $graded->where('passed', true)->where('learning_evaluation_id', $evaluation->id)->max('score') === 100);
        $stars = $complete ? ($perfect ? 3 : 2) : (($done->isNotEmpty() || $best->contains(fn($score) => $score >= 50)) ? 1 : 0);
        return ['completed'=>$complete,'stars'=>$stars,'progress'=>$total?round(100*$finished/$total):0,'score'=>$best->isNotEmpty()?round($best->avg(),1):null,'done_materials'=>$done,'passed_evaluations'=>$passed,'pending'=>$attempts->where('status','pending')->count()];
    }

    // Urutan menggunakan posisi level yang benar-benar memiliki konten terbit,
    // bukan position - 1 (nomor dapat berlubang akibat draft atau penghapusan).
    public static function assertUnlocked($content, int $userId): LearningLevel
    {
        $level = LearningLevel::where('id', $content->learning_level_id)
            ->where('learning_class_id', $content->learning_class_id)
            ->where('teacher_id', $content->teacher_id)->firstOrFail();
        $previous = LearningLevel::where('learning_class_id', $level->learning_class_id)
            ->where('teacher_id', $level->teacher_id)->where('position', '<', $level->position)
            ->orderBy('position')->get();
        foreach ($previous as $item) {
            [$materials, $evaluations] = self::contents($item);
            if ($materials->isEmpty() && $evaluations->isEmpty()) continue;
            abort_unless(self::state($materials, $evaluations, $userId)['stars'] >= 2, 403,
                'Level terkunci. Selesaikan level sebelumnya dan kumpulkan minimal 2 bintang.');
        }
        return $level;
    }

    // Hanya dipanggil setelah level saat ini tuntas. Ikuti urutan level kelas,
    // bukan ID evaluasi atau nomor level + 1. Lewati level tanpa konten terbit.
    public static function nextLevelUrl(LearningLevel $level, int $userId): ?string
    {
        $following = LearningLevel::where('learning_class_id', $level->learning_class_id)
            ->where('teacher_id', $level->teacher_id)->where('position', '>', $level->position)
            ->orderBy('position')->get();
        $map = route('murid.peta-level', ['class_id'=>$level->learning_class_id]);
        foreach ($following as $next) {
            [$materials, $evaluations] = self::contents($next);
            if ($materials->isEmpty() && $evaluations->isEmpty()) continue;
            $state = self::state($materials, $evaluations, $userId);
            if (!$state['completed']) {
                $url = self::nextUrl($next, $userId);
                return $url === $map ? null : $url;
            }
            if ($material = $materials->first()) return route('materi.kelas.show', $material);
            $evaluation = $evaluations->first(fn($item) => in_array($item->template, ['matching','code_choice','flowchart'], true));
            return $evaluation ? route('evaluasi.kelas.show', $evaluation) : null;
        }
        return null;
    }

    public static function nextUrl(LearningLevel $level, int $userId): string
    {
        [$materials,$evaluations] = self::contents($level);
        $state=self::state($materials,$evaluations,$userId);
        foreach($materials as $material) if(!$state['done_materials']->contains($material->id)) return route('materi.kelas.show',$material);
        foreach($evaluations as $evaluation) if(!$state['passed_evaluations']->contains($evaluation->id) && in_array($evaluation->template,['matching','code_choice','flowchart'],true)) return route('evaluasi.kelas.show',$evaluation);
        return route('murid.peta-level',['class_id'=>$level->learning_class_id]);
    }
}
