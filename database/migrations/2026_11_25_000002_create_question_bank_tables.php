<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('questions')) {
    Schema::create('questions', function (Blueprint $table) {
        $table->id();
        $table->string('category', 5)->index();
        $table->string('topic', 80)->nullable()->index();
        $table->text('question');
        $table->json('options');
        $table->string('answer', 1)->nullable();
        $table->text('explanation')->nullable();
        $table->unsignedTinyInteger('difficulty')->default(2);
        $table->foreignId('created_by')->nullable()
            ->constrained('users')->nullOnDelete();
        $table->timestamps();
    });
}

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 10);                      // FULL | TWK | TIU | TKP
            $table->string('status', 12)->default('ongoing'); // ongoing | finished
            $table->unsignedInteger('duration_seconds');
            $table->dateTime('started_at');
            $table->dateTime('ends_at');
            $table->dateTime('finished_at')->nullable();
            $table->unsignedSmallInteger('total_questions')->default(0);
            $table->unsignedSmallInteger('score_twk')->default(0);
            $table->unsignedSmallInteger('score_tiu')->default(0);
            $table->unsignedSmallInteger('score_tkp')->default(0);
            $table->unsignedSmallInteger('score_total')->default(0);
            $table->boolean('passed')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('answer', 1)->nullable();
            $table->boolean('doubtful')->default(false);
            $table->unsignedTinyInteger('score')->default(0);
            $table->unique(['exam_id', 'question_id']);
        });

        Schema::create('practice_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('answer', 1);
            $table->unsignedTinyInteger('score')->default(0);
            $table->timestamps();
            $table->index(['user_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_answers');
        Schema::dropIfExists('exam_answers');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('questions');
    }
};
