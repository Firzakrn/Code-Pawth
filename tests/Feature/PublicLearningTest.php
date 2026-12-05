<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\LearningMaterial;
use App\Models\LearningEvaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLearningTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_material_and_quiz_use_personal_results_not_class_results(): void
    {
        $teacher=User::factory()->create(['role'=>'guru']);
        $student=User::factory()->create(['role'=>'murid']);
        $other=User::factory()->create(['role'=>'murid']);
        $base=['teacher_id'=>$teacher->id,'learning_class_id'=>null,'learning_level_id'=>null,'level'=>'SMP'];
        $material=LearningMaterial::create($base+['title'=>'Python Publik','visibility'=>'public','status'=>'published','type'=>'flashcard','content'=>['cards'=>[['label'=>'Input','front'=>'input()','back'=>'Menerima data']],'level_setup'=>['content_mode'=>'material_evaluation','evaluation_template'=>'code_choice']]]);
        $draft=LearningMaterial::create($base+['title'=>'Materi Rahasia Draft','visibility'=>'public','status'=>'draft','type'=>'flashcard','content'=>['cards'=>[]]]);
        $private=LearningMaterial::create($base+['title'=>'Materi Privat','status'=>'published','type'=>'flashcard','content'=>['cards'=>[]]]);
        $quiz=LearningEvaluation::create($base+['title'=>'Quiz Python','visibility'=>'public','status'=>'published','public_material_id'=>$material->id,'template'=>'code_choice','passing_score'=>75,'content'=>['questions'=>[['type'=>'single_choice','prompt'=>'2+2?','options'=>['3','4','5','6'],'correct_answers'=>['1'],'points'=>10]]]]);
        $this->actingAs($student)->get(route('murid.mandiri',['q'=>'Python']))->assertOk()->assertSee('Python Publik')->assertDontSee('Materi Rahasia Draft')->assertDontSee('Materi Privat');
        $this->get(route('materi.kelas.show',$private))->assertForbidden();
        $this->get(route('materi.kelas.show',$draft))->assertForbidden();
        $this->get(route('evaluasi.kelas.show',$quiz))->assertRedirect(route('materi.kelas.show',$material));
        $this->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['1']]])->assertUnprocessable();
        $this->postJson(route('materi.kelas.complete',$material))->assertOk()->assertJson(['next_url'=>route('evaluasi.kelas.show',$quiz)]);
        $this->postJson(route('materi.kelas.complete',$material))->assertOk();
        $this->assertDatabaseCount('public_material_completions',1);
        $this->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['0']],'score'=>100])->assertOk()->assertJson(['score'=>0,'passed'=>false]);
        $this->postJson(route('evaluasi.kelas.submit',$quiz),['answers'=>[['1']]])->assertOk()->assertJson(['score'=>100,'passed'=>true,'stars'=>3]);
        $this->assertDatabaseCount('public_evaluation_attempts',2);
        $this->assertDatabaseCount('class_evaluation_attempts',0);
        $this->assertDatabaseCount('class_material_completions',0);
        $this->get(route('murid.mandiri.history'))->assertOk()->assertViewHas('attempts',fn($rows)=>$rows->count()===2);
        $this->get(route('knowledge-card'))->assertOk()->assertViewHas('knowledgeCardDecks',fn($decks)=>isset($decks['PUBLIC-'.$material->id]));
        $this->actingAs($other)->get(route('murid.mandiri.history'))->assertOk()->assertViewHas('attempts',fn($rows)=>$rows->isEmpty());
        $this->actingAs($teacher)->get(route('murid.mandiri.history'))->assertForbidden();
    }
    public function test_teacher_creates_public_material_without_a_class_and_old_content_remains_private(): void
    {
        $teacher=User::factory()->create(['role'=>'guru']);
        $data=['title'=>'Materi Publik','level'=>'SD','type'=>'flashcard','status'=>'published','learning_class_id'=>'public','content_mode'=>'material_only','cards'=>[['front'=>'Algoritma','back'=>'Urutan langkah']]];
        $this->actingAs($teacher)->post(route('guru.materi.store'),$data)->assertSessionHasNoErrors();
        $material=LearningMaterial::where('title','Materi Publik')->firstOrFail();
        $this->assertSame('public',$material->visibility);
        $this->assertNull($material->learning_class_id);
        $this->assertNull($material->learning_level_id);
        $this->assertSame('published',$material->status);
    }
}
