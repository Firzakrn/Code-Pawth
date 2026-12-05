<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_class_id')->nullable()->constrained('learning_classes')->nullOnDelete();
            $table->foreignId('learning_level_id')->nullable()->constrained('learning_levels')->nullOnDelete();

            $table->string('title');
            $table->string('template');
            $table->string('level', 10);
            $table->string('status')->default('draft');
            $table->unsignedTinyInteger('passing_score')->default(75);
            $table->json('content');
            $table->timestamps();

            $table->index(['learning_level_id', 'status']);
            $table->index(['teacher_id', 'learning_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_evaluations');
    }
};