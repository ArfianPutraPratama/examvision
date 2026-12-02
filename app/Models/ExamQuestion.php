<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['exam_id', 'sort_order', 'type', 'prompt', 'points'])]
class ExamQuestion extends Model
{
    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'points' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }
}
