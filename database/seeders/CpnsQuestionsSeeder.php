<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class CpnsQuestionsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/cpns_journey_100_soal.json');
        if (! File::exists($path)) {
            throw new \RuntimeException("File soal tidak ditemukan: {$path}");
        }

        $items = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        foreach ($items as $item) {
            DB::table('questions')->updateOrInsert(
                ['question' => $item['question']],
                [
                    'category' => $item['category'],
                    'topic' => $item['topic'],
                    'options' => json_encode($item['options'], JSON_UNESCAPED_UNICODE),
                    'answer' => $item['answer'],
                    'explanation' => $item['explanation'],
                    'difficulty' => $item['difficulty'],
                    'created_by' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->command?->info('100 soal CPNS Journey selesai diproses.');
    }
}
