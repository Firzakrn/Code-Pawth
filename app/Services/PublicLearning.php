<?php
namespace App\Services;

use App\Models\LearningMaterial;
use App\Models\LearningEvaluation;
use Illuminate\Support\Facades\DB;

class PublicLearning
{
    public static function materialQuery() {
        return LearningMaterial::query()->where('visibility','public')->where('status','published')->whereNull('learning_class_id')->whereNull('learning_level_id');
    }
    public static function evaluationQuery() {
        return LearningEvaluation::query()->where('visibility','public')->where('status','published')->whereNull('learning_class_id')->whereNull('learning_level_id')->whereIn('template',['matching','code_choice','flowchart']);
    }
    public static function materialVisible(LearningMaterial $material): bool {
        if (!self::materialQuery()->whereKey($material->id)->exists()) return false;
        return data_get($material->content,'level_setup.content_mode') !== 'material_evaluation' || self::linkedEvaluation($material) !== null;
    }
    public static function linkedEvaluation(LearningMaterial $material): ?LearningEvaluation {
        return self::evaluationQuery()->where('teacher_id',$material->teacher_id)->where('public_material_id',$material->id)->where('template',data_get($material->content,'level_setup.evaluation_template'))->first();
    }
    public static function linkedMaterial(LearningEvaluation $evaluation): ?LearningMaterial {
        if (!$evaluation->public_material_id) return null;
        return self::materialQuery()->where('teacher_id',$evaluation->teacher_id)->whereKey($evaluation->public_material_id)->first();
    }
    public static function evaluationVisible(LearningEvaluation $evaluation): bool {
        if (!self::evaluationQuery()->whereKey($evaluation->id)->exists()) return false;
        if (!$evaluation->public_material_id) return true;
        $material=self::linkedMaterial($evaluation);
        return $material && data_get($material->content,'level_setup.content_mode')==='material_evaluation' && data_get($material->content,'level_setup.evaluation_template')===$evaluation->template;
    }
    public static function materialDone(int $uid,int $id): bool {
        return DB::table('public_material_completions')->where('user_id',$uid)->where('learning_material_id',$id)->exists();
    }
    public static function stars(int $score,int $pass): int {
        return $score===100?3:($score >= $pass ? 2:($score>=50?1:0));
    }
}
