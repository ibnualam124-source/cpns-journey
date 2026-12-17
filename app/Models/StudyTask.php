<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudyTask extends Model
{
    /** kategori => [label, warna, grup kalender] */
    public const CATEGORIES = [
        'TWK'       => ['label' => 'TWK',       'color' => '#7c3aed', 'group' => 'CPNS'],
        'TIU'       => ['label' => 'TIU',       'color' => '#2563eb', 'group' => 'CPNS'],
        'TKP'       => ['label' => 'TKP',       'color' => '#0891b2', 'group' => 'CPNS'],
        'SKRIPSI'   => ['label' => 'Skripsi',   'color' => '#16a34a', 'group' => 'KULIAH'],
        'PEKERJAAN' => ['label' => 'Pekerjaan', 'color' => '#ea580c', 'group' => 'KERJA'],
        'ISTIRAHAT' => ['label' => 'Istirahat', 'color' => '#64748b', 'group' => 'ISTIRAHAT'],
    ];

    protected $fillable = [
        'user_id', 'title', 'calendar_type', 'category', 'task_date',
        'start_time', 'end_time', 'description', 'status', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['task_date' => 'date', 'completed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function groupFor(string $category): string
    {
        return self::CATEGORIES[$category]['group'] ?? 'CPNS';
    }

    public function getColorAttribute(): string
    {
        return self::CATEGORIES[$this->category]['color'] ?? '#64748b';
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category]['label'] ?? $this->category;
    }

    public function getDurationMinutesAttribute(): int
    {
        $s = strtotime(substr($this->start_time, 0, 5));
        $e = strtotime(substr($this->end_time, 0, 5));

        return max(0, (int) (($e - $s) / 60));
    }

    public function getStartHmAttribute(): string
    {
        return substr($this->start_time, 0, 5);
    }

    public function getEndHmAttribute(): string
    {
        return substr($this->end_time, 0, 5);
    }
}
