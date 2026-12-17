<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'exam_date',
        'daily_goal_hours', 'google_email', 'calendar_token',
    ];

    protected $hidden = ['password', 'remember_token', 'calendar_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'exam_date' => 'date',
            'daily_goal_hours' => 'float',
        ];
    }

    public function studyTasks(): HasMany { return $this->hasMany(StudyTask::class); }
    public function exams(): HasMany { return $this->hasMany(Exam::class); }
    public function formations(): HasMany { return $this->hasMany(Formation::class); }
    public function documents(): HasMany { return $this->hasMany(UserDocument::class); }
    public function practiceAnswers(): HasMany { return $this->hasMany(PracticeAnswer::class); }
}
