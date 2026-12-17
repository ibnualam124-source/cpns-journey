<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    
protected $fillable = [
    'category',
    'topic',
    'question',
    'options',
    'answer',
    'explanation',
    'difficulty',
    'created_by',
    'is_active',
];

protected function casts(): array
{
    return [
        'options' => 'array',
        'is_active' => 'boolean',
    ];
}


    /**
     * Menghitung skor jawaban.
     *
     * TWK dan TIU:
     * - Benar = skor maksimal
     * - Salah/kosong = 0
     *
     * TKP:
     * - Mengambil skor dari masing-masing pilihan (1-5).
     * - Tetap mendukung data lama yang belum memiliki skor.
     */
    public function scoreFor(?string $key): int
    {
        if (!$key) {
            return 0;
        }

        $key = strtoupper(trim($key));
        $category = strtoupper($this->category);

        if ($category === 'TKP') {
            foreach ($this->options ?? [] as $option) {
                $optionKey = strtoupper((string) (
                    $option['value'] ?? $option['key'] ?? ''
                ));

                if ($optionKey === $key) {
                    // Kompatibel dengan soal TKP baru yang sudah memiliki skor.
                    if (isset($option['score'])) {
                        return max(0, min(5, (int) $option['score']));
                    }

                    // Kompatibel dengan soal TKP lama.
                    return strtoupper((string) $this->answer) === $key
                        ? (int) config('cat.max_per_question', 5)
                        : 0;
                }
            }

            return 0;
        }

        return $key === strtoupper((string) $this->answer)
            ? (int) config('cat.max_per_question', 5)
            : 0;
    }

    /**
     * Mengembalikan pilihan dengan skor tertinggi.
     * Dipakai untuk pembahasan setelah ujian selesai.
     */
    public function bestKey(): ?string
    {
        if (strtoupper($this->category) !== 'TKP') {
            return $this->answer;
        }

        $bestKey = null;
        $bestScore = -1;
        $hasWeightedScore = false;

        foreach ($this->options ?? [] as $option) {
            if (!isset($option['score'])) {
                continue;
            }

            $hasWeightedScore = true;
            $score = (int) $option['score'];

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestKey = $option['value'] ?? $option['key'] ?? null;
            }
        }

        // Jika data TKP belum memiliki bobot, gunakan kunci lama.
        if (!$hasWeightedScore) {
            return $this->answer;
        }

        return $bestKey;
    }
}
