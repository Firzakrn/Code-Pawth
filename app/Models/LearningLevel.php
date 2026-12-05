<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningLevel extends Model
{
    protected $fillable = [
        'teacher_id', 'learning_class_id', 'title', 'position', 'status',
    ];

    public function learningClass(): BelongsTo
    {
        return $this->belongsTo(LearningClass::class, 'learning_class_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class, 'learning_level_id');
    }
}
