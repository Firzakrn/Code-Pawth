<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use App\Models\LearningEvaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassLearningResultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_results_are_graded_on_server_and_level_is_complete_only_after_material_and_pass(): void
    {
        $teacher=User::factory()->create(['role'=>'guru']);
        $student=User::factory()->create(['role'=>'murid']);
        $outsider=User::factory()->create(['role'=>'murid']);
        $class=$teacher->teachingClasses()->create(['name'=>'Informatika 7A','level'=>'SMP','join_code'=>'TESTABC']);
        $student->joinedClasses()->attach($class->id);
        $base=['teacher_id'=>$teacher->id,'learning_class_id'=>$class->id,'status'=>'published'];
        $level=LearningLevel::create($base+['title'=>'Algoritma','position'=>1]);
        $content=$base+['learning_level_id'=>$level->id,'level'=>'SMP'];
        $material=LearningMaterial::create($content+['title'=>'Materi','type'=>'flashcard','content'=>['cards'=>[]]]);
        $quiz=LearningEvaluation::create($content+['title'=>'Quiz','template'=>'code_choice','passing_score'=>75,'content'=>['questions'=>[['type'=>'single_choice','prompt'=>'2+2?','options'=>['3','4','5','6'],'correct_answers'=>['1'],'points'=>10]]]]);
        $this->actingAs($outsider)->postJson(route('materi.kelas.complete',$material))->assertForbidden();
        $this->actingAs($student)->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['1']]])->assertUnprocessable();
        $this->postJson(route('materi.kelas.complete',$material))->assertOk();
        $this->postJson(route('materi.kelas.complete',$material))->assertOk();
        $this->assertDatabaseCount('class_material_completions',1);
        $this->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['0']],'score'=>100])->assertOk()->assertJson(['score'=>0,'passed'=>false,'stars'=>1]);
        $this->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['1']]])->assertOk()->assertJson(['score'=>100,'passed'=>true,'completed'=>true,'stars'=>3]);
        $this->assertDatabaseCount('class_evaluation_attempts',2);
        $this->get(route('murid.peta-level',['class_id'=>$class->id]))->assertOk()->assertViewHas('teacherLevels',fn($levels)=>$levels[0]['completed'] && $levels[0]['stars']===3);
        $this->actingAs($teacher)->get(route('guru.rekap-nilai'))->assertOk()->assertViewHas('rows',fn($rows)=>$rows->first()['completed']===1 && $rows->first()['average']==100);
        $other=User::factory()->create(['role'=>'guru']);
        $this->actingAs($other)->get(route('guru.rekap-nilai'))->assertOk()->assertViewHas('rows',fn($rows)=>$rows->isEmpty());
    }
    public function test_two_stars_unlock_next_published_level_only_for_students(): void
    {
        $teacher=User::factory()->create(['role'=>'guru']);
        $student=User::factory()->create(['role'=>'murid']);
        $class=$teacher->teachingClasses()->create(['name'=>'Kelas Urutan','level'=>'SMP','join_code'=>'LOCK123']);
        $student->joinedClasses()->attach($class->id);
        $base=['teacher_id'=>$teacher->id,'learning_class_id'=>$class->id,'status'=>'published'];
        $first=LearningLevel::create($base+['title'=>'Pertama','position'=>1]);
        LearningLevel::create(array_merge($base,['title'=>'Draft','position'=>2,'status'=>'draft']));
        $next=LearningLevel::create($base+['title'=>'Berikutnya','position'=>3]);
        $last=LearningLevel::create($base+['title'=>'Terakhir','position'=>4]);
        $questions=array_fill(0,4,['type'=>'single_choice','prompt'=>'2+2?','options'=>['3','4','5','6'],'correct_answers'=>['1'],'points'=>10]);
        $quiz=LearningEvaluation::create($base+['learning_level_id'=>$first->id,'level'=>'SMP','title'=>'Quiz','template'=>'code_choice','passing_score'=>75,'content'=>['questions'=>$questions]]);
        $material=LearningMaterial::create($base+['learning_level_id'=>$next->id,'level'=>'SMP','title'=>'Materi','type'=>'flashcard','content'=>['cards'=>[]]]);
        $lastQuiz=LearningEvaluation::create($base+['learning_level_id'=>$last->id,'level'=>'SMP','title'=>'Quiz akhir','template'=>'code_choice','passing_score'=>75,'content'=>['questions'=>$questions]]);
        $this->actingAs($teacher)->get(route('guru.peta-level',['class_id'=>$class->id]))->assertOk()->assertViewHas('teacherLevels',fn($levels)=>!in_array(true,array_column($levels,'locked'),true));
        $this->get(route('evaluasi.kelas.show',$lastQuiz))->assertOk();
        $this->actingAs($student)->get(route('materi.kelas.show',$material))->assertForbidden();
        $this->postJson(route('materi.kelas.complete',$material))->assertForbidden();
        $this->get(route('evaluasi.kelas.show',$lastQuiz))->assertForbidden();
        $this->postJson(route('evaluasi.kelas.submit',$lastQuiz),['answers'=>[['1'],['1'],['1'],['1']]])->assertForbidden();
        $this->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['1'],['1'],['0'],['0']]])->assertOk()->assertJson(['score'=>50,'stars'=>1,'completed'=>false]);
        $this->get(route('materi.kelas.show',$material))->assertForbidden();
        $this->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['1'],['1'],['1'],['0']]])->assertOk()->assertJson(['score'=>75,'stars'=>2,'completed'=>true]);
        $this->get(route('murid.peta-level',['class_id'=>$class->id]))->assertOk()->assertViewHas('teacherLevels',fn($levels)=>count($levels)===3 && $levels[0]['stars']===2 && !$levels[1]['locked'] && $levels[2]['locked']);
        $this->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['1'],['1'],['1'],['1']]])->assertOk()->assertJson(['stars'=>3]);
        $this->get(route('materi.kelas.show',$material))->assertOk();
        $this->postJson(route('materi.kelas.complete',$material))->assertOk();
        $this->get(route('evaluasi.kelas.show',$lastQuiz))->assertOk();
        $this->actingAs($teacher)->get(route('guru.peta-level',['class_id'=>$class->id]))->assertOk()->assertViewHas('teacherLevels',fn($levels)=>!in_array(true,array_column($levels,'locked'),true));
    }
}
