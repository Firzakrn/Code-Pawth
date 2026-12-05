<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('learning_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_class_id')->constrained('learning_classes')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('title');
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->unique(['learning_class_id', 'position']);
        });

        Schema::table('learning_materials', function (Blueprint $table) {
            $table->foreignId('learning_level_id')->nullable()->after('learning_class_id')
                  ->constrained('learning_levels')->nullOnDelete();
        });

        // Migrasi konten lama: satu materi di kelas menjadi satu level.
        // Tidak menghapus atau mengubah field isi materi apa pun.
        $positions = [];
        DB::table('learning_materials')
            ->whereNotNull('learning_class_id')
            ->orderBy('id')
            ->chunkById(100, function ($materials) use (&$positions) {
                foreach ($materials as $material) {
                    $class = DB::table('learning_classes')->where('id', $material->learning_class_id)->first();
                    if (!$class || $class->join_code === 'DEMOPWT' || (int) $class->teacher_id !== (int) $material->teacher_id) {
                        continue;
                    }
                    $classId = (int) $material->learning_class_id;
                    $positions[$classId] = ($positions[$classId] ?? 0) + 1;
                    $id = DB::table('learning_levels')->insertGetId([
                        'teacher_id' => $material->teacher_id,
                        'learning_class_id' => $classId,
                        'position' => $positions[$classId],
                        'title' => $material->title,
                        'status' => $material->status === 'published' ? 'published' : 'draft',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('learning_materials')->where('id', $material->id)->update(['learning_level_id' => $id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('learning_level_id');
        });
        Schema::dropIfExists('learning_levels');
    }
};
