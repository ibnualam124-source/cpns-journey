<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_tasks', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at')->nullable()->after('status');
        });

        // enum -> string agar kategori fleksibel (TWK, TIU, TKP, SKRIPSI, PEKERJAAN, ISTIRAHAT, ...)
        Schema::table('study_tasks', function (Blueprint $table) {
            $table->string('category', 30)->default('LAINNYA')->change();
            $table->index(['user_id', 'task_date']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->date('exam_date')->nullable();
            $table->decimal('daily_goal_hours', 3, 1)->default(3);
            $table->string('google_email')->nullable();
            $table->string('calendar_token', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'exam_date', 'daily_goal_hours', 'google_email', 'calendar_token']);
        });
        Schema::table('study_tasks', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'task_date']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('completed_at');
        });
    }
};
