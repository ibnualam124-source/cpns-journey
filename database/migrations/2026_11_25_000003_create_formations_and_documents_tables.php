
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('formations')) {
            Schema::create('formations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('agency');
                $table->string('position');
                $table->string('track', 10)->default('PUSAT');
                $table->string('education')->nullable();
                $table->string('location')->nullable();
                $table->unsignedInteger('quota')->nullable();
                $table->unsignedSmallInteger('target_score')->nullable();
                $table->date('deadline')->nullable();
                $table->string('status', 20)->default('incaran');
                $table->string('url')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'track']);
            });
        }

        if (!Schema::hasTable('user_documents')) {
            Schema::create('user_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('scope', 10)->default('ALL');
                $table->string('status', 10)->default('todo');
                $table->date('expires_at')->nullable();
                $table->text('notes')->nullable();
                $table->string('file_path')->nullable();
                $table->string('file_name')->nullable();
                $table->unsignedSmallInteger('sort')->default(0);
                $table->timestamps();
                $table->index(['user_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_documents');
        Schema::dropIfExists('formations');
    }
};
