<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use App\Models\LearningEvaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EssayParticipationTest extends TestCase
{
    use RefreshDatabase;

    public function test_essay_is_optional_and_half_credit_is_saved_without_pending(): void
    {
        $teacher = User::factory()->create(['role'=>'guru']);
        $student = User::factory()->create(['role'=>'murid']);
        $class = $teacher->teachingClasses()->create(['name'=>'Uraian','level'=>'SMP','join_code'=>'ESSAY12']);
        $student->joinedClasses()->attach($class->id);
        $base = ['teacher_id'=>$teacher->id,'learning_class_id'=>$class->id,'status'=>'published'];
        $first = LearningLevel::create($base+['title'=>'Pertama','position'=>1]);
        LearningLevel::create(array_merge($base,['title'=>'Draft kosong','position'=>2,'status'=>'draft']));
        $next = LearningLevel::create($base+['title'=>'Berikutnya','position'=>3]);
        $questions = array_fill(0,3,['type'=>'single_choice','prompt'=>'2+2?','options'=>['3','4','5','6'],'correct_answers'=>['1'],'points'=>25]);
        $questions[] = ['type'=>'essay','prompt'=>'Jelaskan variabel','points'=>25];
        $quiz = LearningEvaluation::create($base+['learning_level_id'=>$first->id,'level'=>'SMP','title'=>'Quiz','template'=>'code_choice','passing_score'=>80,'content'=>['questions'=>$questions]]);
        $material = LearningMaterial::create($base+['learning_level_id'=>$next->id,'level'=>'SMP','title'=>'Materi','type'=>'flashcard','content'=>['cards'=>[]]]);
        $this->actingAs($student)->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['1'],['1'],['1'],'']])->assertOk()->assertJson(['score'=>75,'pending'=>false,'passed'=>false,'next_level_url'=>null]);
        $this->assertDatabaseHas('class_evaluation_attempts',['user_id'=>$student->id,'learning_evaluation_id'=>$quiz->id,'score'=>75,'status'=>'graded']);
        $this->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['1'],['1'],['1'],'Variabel menyimpan data']])->assertOk()->assertJson(['score'=>88,'pending'=>false,'passed'=>true,'completed'=>true,'stars'=>2,'next_level_url'=>route('materi.kelas.show',$material)]);
        $this->assertDatabaseHas('class_evaluation_attempts',['user_id'=>$student->id,'learning_evaluation_id'=>$quiz->id,'score'=>88,'status'=>'graded']);
        $this->get(route('murid.peta-level',['class_id'=>$class->id]))->assertOk()->assertViewHas('teacherLevels',fn($levels)=>$levels[0]['stars']===2 && !$levels[1]['locked']);
        $this->postJson(route('materi.kelas.complete',$material))->assertOk();
        $lastQuiz = LearningEvaluation::create($base+['learning_level_id'=>$next->id,'level'=>'SMP','title'=>'Quiz akhir','template'=>'code_choice','passing_score'=>80,'content'=>['questions'=>$questions]]);
        $this->postJson(route('evaluasi.kelas.submit',$lastQuiz),['answers'=>[['1'],['1'],['1'],'Variabel menyimpan data']])->assertOk()->assertJson(['passed'=>true,'completed'=>true,'next_level_url'=>null,'next_url'=>route('murid.peta-level',['class_id'=>$class->id])]);
    }
}
