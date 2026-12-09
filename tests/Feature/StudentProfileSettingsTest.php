<?php

namespace Tests\Feature;

use App\Models\LearningClass;
use App\Models\LearningLevel;
use App\Models\LearningMaterial;
use App\Models\StudentLevelProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_settings_displays_real_stars_star_based_level_and_class_completion(): void
    {
        $teacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Budi']);
        $student = User::factory()->create(['role' => 'murid', 'name' => 'Siti']);

        // 4 level bawaan (codepawth_free_decks) = 12 bintang maksimal.
        // Murid menyelesaikan 2 level dengan 3 bintang masing-masing = 6 bintang.
        StudentLevelProgress::create([
            'user_id' => $student->id,
            'class_code' => 'DEMOPWT',
            'jenjang' => 'SD',
            'level_id' => 1,
            'score' => 100,
            'stars' => 3,
            'completed_at' => now(),
        ]);
        StudentLevelProgress::create([
            'user_id' => $student->id,
            'class_code' => 'DEMOPWT',
            'jenjang' => 'SD',
            'level_id' => 2,
            'score' => 100,
            'stars' => 3,
            'completed_at' => now(),
        ]);

        // Tambah 1 kelas guru berisi 2 level (6 bintang maksimal), 1 level selesai (3 bintang).
        $classA = LearningClass::create([
            'teacher_id' => $teacher->id,
            'name' => 'Algoritma Dasar',
            'level' => 'Umum',
            'join_code' => 'ALG1234',
        ]);
        $student->joinedClasses()->attach($classA->id);

        $level1 = LearningLevel::create([
            'teacher_id' => $teacher->id,
            'learning_class_id' => $classA->id,
            'title' => 'Pengenalan',
            'position' => 1,
            'status' => 'published',
        ]);
        $level2 = LearningLevel::create([
            'teacher_id' => $teacher->id,
            'learning_class_id' => $classA->id,
            'title' => 'Lanjutan',
            'position' => 2,
            'status' => 'published',
        ]);

        $material1 = LearningMaterial::create([
            'teacher_id' => $teacher->id,
            'learning_class_id' => $classA->id,
            'learning_level_id' => $level1->id,
            'title' => 'Materi 1',
            'type' => 'flashcard',
            'level' => 'SMP',
            'status' => 'published',
            'content' => ['cards' => []],
        ]);
        LearningMaterial::create([
            'teacher_id' => $teacher->id,
            'learning_class_id' => $classA->id,
            'learning_level_id' => $level2->id,
            'title' => 'Materi 2',
            'type' => 'flashcard',
            'level' => 'SMP',
            'status' => 'published',
            'content' => ['cards' => []],
        ]);

        DB::table('class_material_completions')->insert([
            'user_id' => $student->id,
            'learning_material_id' => $material1->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Total bintang = 6 (demo) + 3 (kelas) = 9; Max = 12 + 6 = 18; Level = floor(9/6) + 1 = Level 2.
        $this->actingAs($student)
            ->get(route('pengaturan'))
            ->assertOk()
            ->assertSee('9')
            ->assertSee('/ 18')
            ->assertSee('Level 2')
            ->assertSee('ALG1234')
            ->assertSee('1/2 Level')
            ->assertSee('50%')
            ->assertSee('3 / 6 Bintang');

        // Murid bergabung ke kelas baru berisi 2 level (6 bintang maksimal lagi).
        // Maksimal bintang bertambah (18 -> 24), namun total bintang (9) dan Level (Level 2) tidak turun.
        $classB = LearningClass::create([
            'teacher_id' => $teacher->id,
            'name' => 'Python Lanjut',
            'level' => 'Umum',
            'join_code' => 'PYT5678',
        ]);
        $student->joinedClasses()->attach($classB->id);

        $levelB1 = LearningLevel::create([
            'teacher_id' => $teacher->id,
            'learning_class_id' => $classB->id,
            'title' => 'Fungsi',
            'position' => 1,
            'status' => 'published',
        ]);
        $levelB2 = LearningLevel::create([
            'teacher_id' => $teacher->id,
            'learning_class_id' => $classB->id,
            'title' => 'Rekursi',
            'position' => 2,
            'status' => 'published',
        ]);
        LearningMaterial::create([
            'teacher_id' => $teacher->id,
            'learning_class_id' => $classB->id,
            'learning_level_id' => $levelB1->id,
            'title' => 'Materi Fungsi',
            'type' => 'flashcard',
            'level' => 'SMA',
            'status' => 'published',
            'content' => ['cards' => []],
        ]);
        LearningMaterial::create([
            'teacher_id' => $teacher->id,
            'learning_class_id' => $classB->id,
            'learning_level_id' => $levelB2->id,
            'title' => 'Materi Rekursi',
            'type' => 'flashcard',
            'level' => 'SMA',
            'status' => 'published',
            'content' => ['cards' => []],
        ]);

        $this->actingAs($student)
            ->get(route('pengaturan'))
            ->assertOk()
            ->assertSee('9')
            ->assertSee('/ 24')
            ->assertSee('Level 2')
            ->assertSee('PYT5678')
            ->assertSee('0/2 Level')
            ->assertSee('0%');
    }
}
