<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    
public function up(): void
{
    Schema::create('study_tasks', function (Blueprint $table) {
        $table->id();
        $table->string('title');
        $table->enum('category', [
            'TWK',
            'TIU',
            'TKP',
            'SKRIPSI',
            'PEKERJAAN',
            'ISTIRAHAT',
            'LAINNYA'
        ]);
        $table->date('task_date');
        $table->time('start_time');
        $table->time('end_time');
        $table->text('description')->nullable();
        $table->enum('status', [
            'pending',
            'completed'
        ])->default('pending');
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('study_tasks');
    }
};
