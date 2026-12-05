<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_materials', function (Blueprint $table) {

            $table->id();

            // Guru pembuat materi
            $table->foreignId('teacher_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Kelas tujuan (boleh kosong untuk draft)
            $table->foreignId('learning_class_id')
                ->nullable()
                ->constrained('learning_classes')
                ->nullOnDelete();

            // Informasi materi
            $table->string('title', 255);

            // flashcard, artikel, coding, foto
            $table->string('type', 30);

            // SD, SMP, SMA
            $table->string('level', 20);

            // draft atau published
            $table->string('status', 20)
                ->default('draft');

            // Isi materi dalam format JSON
            $table->json('content');

            $table->timestamps();

            // Mempercepat pencarian materi Guru
            $table->index([
                'teacher_id',
                'type',
            ]);

            $table->index([
                'learning_class_id',
                'status',
            ]);
        });
    }

    /**
     * Membatalkan pembuatan tabel.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_materials');
    }
};