<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PracticeAnswer extends Model
{
    protected $fillable = ['user_id', 'question_id', 'answer', 'score'];

    public function question(): BelongsTo { return $this->belongsTo(Question::class); }
}
