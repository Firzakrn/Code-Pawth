<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('class_material_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_material_id')->constrained('learning_materials')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'learning_material_id']);
        });
        Schema::create('class_evaluation_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_evaluation_id')->constrained('learning_evaluations')->cascadeOnDelete();
            $table->json('answers');
            $table->unsignedTinyInteger('score')->nullable();
            $table->unsignedTinyInteger('passing_score');
            $table->boolean('passed')->default(false);
            $table->string('status')->default('graded');
            $table->timestamps();
            $table->index(['learning_evaluation_id', 'user_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('class_evaluation_attempts');
        Schema::dropIfExists('class_material_completions');
    }
};
