<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use App\Models\LearningEvaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningResultNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_matching_flowchart_and_material_return_next_level_only_after_completion(): void
    {
        $teacher=User::factory()->create(['role'=>'guru']);
        $student=User::factory()->create(['role'=>'murid']);
        $class=$teacher->teachingClasses()->create(['name'=>'Navigasi','level'=>'SMP','join_code'=>'NAV1234']);
        $student->joinedClasses()->attach($class->id);
        $base=['teacher_id'=>$teacher->id,'learning_class_id'=>$class->id,'status'=>'published'];
        $first=LearningLevel::create($base+['title'=>'Matching','position'=>1]);
        $second=LearningLevel::create($base+['title'=>'Flowchart','position'=>2]);
        $third=LearningLevel::create($base+['title'=>'Materi','position'=>3]);
        $last=LearningLevel::create($base+['title'=>'Materi akhir','position'=>4]);
        $matching=LearningEvaluation::create($base+['learning_level_id'=>$first->id,'level'=>'SMP','title'=>'Matching','template'=>'matching','passing_score'=>80,'content'=>['questions'=>[['left'=>'A','right'=>'a'],['left'=>'B','right'=>'b']]]]);
        $graph=['nodes'=>[['id'=>'s','type'=>'start','label'=>'Mulai'],['id'=>'p','type'=>'output','label'=>'Tampilkan Halo'],['id'=>'e','type'=>'end','label'=>'Selesai']], 'edges'=>[['source'=>'s','target'=>'p','label'=>''],['source'=>'p','target'=>'e','label'=>'']]];
        $flow=LearningEvaluation::create($base+['learning_level_id'=>$second->id,'level'=>'SMP','title'=>'Flowchart','template'=>'flowchart','passing_score'=>80,'content'=>['questions'=>[['flowchart_json'=>$graph]]]]);
        $material=LearningMaterial::create($base+['learning_level_id'=>$third->id,'level'=>'SMP','title'=>'Materi','type'=>'flashcard','content'=>['cards'=>[]]]);
        $lastMaterial=LearningMaterial::create($base+['learning_level_id'=>$last->id,'level'=>'SMP','title'=>'Akhir','type'=>'flashcard','content'=>['cards'=>[]]]);
        $this->actingAs($student)->postJson(route('evaluasi.kelas.submit',$matching),['answers'=>[1=>2,2=>1]])->assertOk()->assertJson(['passed'=>false,'next_level_url'=>null]);
        $this->postJson(route('evaluasi.kelas.submit',$matching),['answers'=>[1=>1,2=>2]])->assertOk()->assertJson(['passed'=>true,'stars'=>3,'next_level_url'=>route('evaluasi.kelas.show',$flow)]);
        $alternative=$graph; $alternative['nodes'][1]['label']='Tampilkan Hai';
        $this->postJson(route('evaluasi.kelas.submit',$flow),['answers'=>['graph'=>$alternative]])->assertOk()->assertJson(['pending'=>true,'next_level_url'=>null]);
        $this->postJson(route('evaluasi.kelas.submit',$flow),['answers'=>['graph'=>$graph]])->assertOk()->assertJson(['passed'=>true,'stars'=>3,'next_level_url'=>route('materi.kelas.show',$material)]);
        $this->postJson(route('materi.kelas.complete',$material))->assertOk()->assertJson(['completed'=>true,'stars'=>3,'next_level_url'=>route('materi.kelas.show',$lastMaterial)]);
        $this->postJson(route('materi.kelas.complete',$lastMaterial))->assertOk()->assertJson(['completed'=>true,'stars'=>3,'next_level_url'=>null,'next_url'=>route('murid.peta-level',['class_id'=>$class->id])]);
    }

    public function test_combined_level_material_always_continues_to_same_level_evaluation(): void
    {
        $teacher=User::factory()->create(['role'=>'guru']);
        $student=User::factory()->create(['role'=>'murid']);
        $class=$teacher->teachingClasses()->create(['name'=>'Gabungan','level'=>'SMP','join_code'=>'NAV5678']);
        $student->joinedClasses()->attach($class->id);
        $base=['teacher_id'=>$teacher->id,'learning_class_id'=>$class->id,'status'=>'published'];
        $first=LearningLevel::create($base+['title'=>'Gabungan','position'=>1]);
        $next=LearningLevel::create($base+['title'=>'Berikutnya','position'=>2]);
        $material=LearningMaterial::create($base+['learning_level_id'=>$first->id,'level'=>'SMP','title'=>'Materi','type'=>'flashcard','content'=>['cards'=>[]]]);
        $evaluation=LearningEvaluation::create($base+['learning_level_id'=>$first->id,'level'=>'SMP','title'=>'Matching','template'=>'matching','passing_score'=>80,'content'=>['questions'=>[['left'=>'A','right'=>'a'],['left'=>'B','right'=>'b']]]]);
        $nextMaterial=LearningMaterial::create($base+['learning_level_id'=>$next->id,'level'=>'SMP','title'=>'Materi berikutnya','type'=>'flashcard','content'=>['cards'=>[]]]);
        $evaluationUrl=route('evaluasi.kelas.show',$evaluation);
        $this->actingAs($student)->postJson(route('materi.kelas.complete',$material))->assertOk()->assertJson(['completed'=>false,'stars'=>1,'next_activity_url'=>$evaluationUrl,'next_level_url'=>null,'next_url'=>$evaluationUrl]);
        $this->postJson(route('evaluasi.kelas.submit',$evaluation),['answers'=>[1=>1,2=>2]])->assertOk()->assertJson(['completed'=>true,'stars'=>3,'next_level_url'=>route('materi.kelas.show',$nextMaterial)]);
        $this->postJson(route('materi.kelas.complete',$material))->assertOk()->assertJson(['completed'=>true,'stars'=>3,'next_activity_url'=>$evaluationUrl,'next_level_url'=>null,'next_url'=>$evaluationUrl]);
    }
}
