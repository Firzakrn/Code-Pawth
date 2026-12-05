<?php

namespace Tests\Feature;

use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use App\Models\LearningEvaluation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentClassNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_join_two_classes_and_maps_are_isolated(): void
    {
        $student = User::factory()->create(['role' => 'murid']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $otherTeacher = User::factory()->create(['role' => 'guru']);
        $a = $teacher->teachingClasses()->create(['name' => 'Algoritma A', 'level' => 'SMP', 'join_code' => 'ABC1234']);
        $b = $otherTeacher->teachingClasses()->create(['name' => 'Coding B', 'level' => 'SMP', 'join_code' => 'DEF1234']);
        $c = $otherTeacher->teachingClasses()->create(['name' => 'Kelas Rahasia', 'level' => 'SMA', 'join_code' => 'GHI1234']);
        $this->actingAs($student);
        foreach ([$a, $b, $a] as $class) {
            $this->post(route('murid.kelas.join'), ['join_code' => $class->join_code])->assertRedirect();
        }
        $this->assertCount(2, $student->joinedClasses()->get());
        $this->get(route('murid.dashboard'))->assertOk()
            ->assertSee(route('murid.peta-level', ['class_id' => $a->id]))
            ->assertSee(route('murid.peta-level', ['class_id' => $b->id]));

        foreach ([$a, $b, $c] as $class) {
            $level = LearningLevel::create(['teacher_id' => $class->teacher_id, 'learning_class_id' => $class->id, 'title' => 'Level ' . $class->name, 'position' => 1, 'status' => 'published']);
            $material = LearningMaterial::create(['teacher_id' => $class->teacher_id, 'learning_class_id' => $class->id, 'learning_level_id' => $level->id, 'title' => 'Materi ' . $class->name, 'type' => 'flashcard', 'level' => $class->level, 'status' => 'published', 'content' => ['cards' => []]]);
            if ($class->is($a)) $firstMaterial = $material;
            if ($class->is($c)) $privateMaterial = $material;
        }
        $this->get(route('murid.peta-level', ['class_id' => $a->id]))->assertOk()
            ->assertViewHas('teacherLevels', fn ($levels) => count($levels) === 1 && $levels[0]['material_id'] === $firstMaterial->id);
        $this->get(route('murid.peta-level', ['class_id' => $b->id]))->assertOk()
            ->assertViewHas('teacherLevels', fn ($levels) => count($levels) === 1 && $levels[0]['title'] === 'Level Coding B');
        $this->get(route('murid.peta-level', ['class_id' => $c->id]))->assertNotFound();
        $this->get(route('materi.kelas.show', $privateMaterial))->assertForbidden();
        $this->get(route('guru.peta-level'))->assertForbidden();
    }

    public function test_published_level_types_choose_the_correct_learning_page(): void
    {
        $student = User::factory()->create(['role' => 'murid']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $class = $teacher->teachingClasses()->create(['name' => 'Kelas Gabungan', 'level' => 'SMP', 'join_code' => 'XYZ1234']);
        $student->joinedClasses()->attach($class->id);
        $base = ['teacher_id' => $teacher->id, 'learning_class_id' => $class->id, 'status' => 'published'];
        foreach (['material', 'evaluation', 'both', 'draft'] as $index => $kind) {
            $level = LearningLevel::create(array_merge($base, ['title' => 'Level ' . $kind, 'position' => $index + 1]));
            $contentBase = array_merge($base, ['learning_level_id' => $level->id, 'level' => 'SMP']);
            if ($kind !== 'evaluation') {
                $material = LearningMaterial::create(array_merge($contentBase, ['title' => 'Materi ' . $kind, 'type' => 'flashcard', 'content' => ['cards' => []], 'status' => $kind === 'draft' ? 'draft' : 'published']));
            }
            if (in_array($kind, ['evaluation', 'both'], true)) {
                $evaluation = LearningEvaluation::create(array_merge($contentBase, ['title' => 'Evaluasi ' . $kind, 'template' => 'matching', 'passing_score' => 80, 'content' => ['questions' => []]]));
                if ($kind === 'evaluation') $evaluationOnly = $evaluation;
            }
            if ($kind === 'material') $materialOnly = $material;
            if ($kind === 'both') $combinedMaterial = $material;
            if ($kind === 'draft') $draft = $material;
        }
        $response = $this->actingAs($student)->get(route('murid.peta-level', ['class_id' => $class->id]));
        $response->assertOk()->assertViewHas('teacherLevels', function ($levels) use ($materialOnly, $evaluationOnly, $combinedMaterial) {
            return array_column($levels, 'kind') === ['material', 'evaluation', 'both']
                && $levels[0]['url'] === route('materi.kelas.show', $materialOnly)
                && $levels[1]['locked'] && $levels[1]['url'] === null
                && $levels[2]['locked'] && $levels[2]['url'] === null;
        });
        $this->get(route('materi.kelas.show', $draft))->assertForbidden();
    }
}
