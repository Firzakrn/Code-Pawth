<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('learning_materials',function(Blueprint $t){
            $t->string('visibility',12)->default('class');
            $t->index(['visibility','status']);
        });
        Schema::table('learning_evaluations',function(Blueprint $t){
            $t->string('visibility',12)->default('class');
            $t->foreignId('public_material_id')->nullable()->unique()->constrained('learning_materials')->cascadeOnDelete();
            $t->index(['visibility','status']);
        });
        Schema::create('public_material_completions',function(Blueprint $t){
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $t->timestamps(); $t->unique(['user_id','learning_material_id'],'public_material_user_unique');
        });
        Schema::create('public_evaluation_attempts',function(Blueprint $t){
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('learning_evaluation_id')->constrained()->cascadeOnDelete();
            $t->json('answers'); $t->unsignedTinyInteger('score'); $t->unsignedTinyInteger('passing_score'); $t->boolean('passed'); $t->timestamps();
            $t->index(['user_id','learning_evaluation_id'],'public_attempt_user_eval_index');
        });
    }
    public function down(): void {
        Schema::dropIfExists('public_evaluation_attempts'); Schema::dropIfExists('public_material_completions');
        Schema::table('learning_evaluations',function(Blueprint $t){$t->dropForeign(['public_material_id']); $t->dropUnique(['public_material_id']); $t->dropIndex(['visibility','status']); $t->dropColumn(['public_material_id','visibility']);});
        Schema::table('learning_materials',function(Blueprint $t){$t->dropIndex(['visibility','status']); $t->dropColumn('visibility');});
    }
};
