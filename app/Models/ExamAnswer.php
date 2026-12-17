<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = ['exam_id', 'question_id', 'position', 'answer', 'doubtful', 'score'];

    protected function casts(): array
    {
        return ['doubtful' => 'boolean'];
    }

    public function exam(): BelongsTo { return $this->belongsTo(Exam::class); }
    public function question(): BelongsTo { return $this->belongsTo(Question::class); }
}
