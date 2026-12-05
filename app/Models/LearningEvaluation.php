<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningEvaluation extends Model
{
    protected $fillable = [
        'teacher_id',
        'visibility', 'public_material_id',
        'learning_class_id',
        'learning_level_id',
        'title',
        'template',
        'level',
        'status',
        'passing_score',
        'content',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function learningClass(): BelongsTo
    {
        return $this->belongsTo(LearningClass::class, 'learning_class_id');
    }

    public function learningLevel(): BelongsTo
    {
        return $this->belongsTo(LearningLevel::class, 'learning_level_id');
    }
}