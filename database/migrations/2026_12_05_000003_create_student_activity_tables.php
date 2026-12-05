<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->foreignId('alternative_id')->nullable()->constrained()->nullOnDelete();
            $table->char('selected_label', 1)->nullable();
            $table->boolean('is_correct');
            $table->string('mode', 20)->default('practica');
            $table->unsignedInteger('time_spent_seconds')->nullable();
            // Número de vez que el estudiante responde esta misma pregunta (1 = nueva).
            $table->unsignedInteger('attempt_number')->default(1);
            // Copia de la pregunta tal como se respondió, para que el historial
            // no cambie si después se edita la pregunta.
            $table->unsignedInteger('question_version');
            $table->json('question_snapshot');
            $table->timestamps();

            $table->index(['user_id', 'question_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'question_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('description')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('user_answers');
    }
};
