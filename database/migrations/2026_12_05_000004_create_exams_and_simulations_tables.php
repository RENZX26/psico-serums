<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2: archivo de exámenes anteriores y simulacros.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('year')->nullable()->index();
            // Convocatoria, p. ej. "2024-I".
            $table->string('call', 60)->nullable();
            $table->string('career', 80)->default('Psicología');
            $table->string('document_type', 30)->default('recopilado');
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('verification_status', 30)->default('no_verificada');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            // Documento original (solo si hay autorización), en almacenamiento privado.
            $table->string('document_path')->nullable();
            $table->string('document_name')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('exam_question', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['exam_id', 'question_id']);
        });

        Schema::create('simulation_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            // general | areas | examen
            $table->string('kind', 20)->default('general');
            // Configuración y reglas usadas, guardadas para que el resultado sea reproducible.
            $table->json('config');
            $table->decimal('points_correct', 6, 2)->default(1);
            $table->decimal('points_incorrect', 6, 2)->default(0);
            $table->unsignedInteger('duration_seconds');
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('submitted_at')->nullable();
            $table->boolean('auto_submitted')->default(false);
            $table->string('status', 20)->default('en_curso')->index();
            $table->unsignedSmallInteger('total')->default(0);
            $table->unsignedSmallInteger('correct_count')->default(0);
            $table->unsignedSmallInteger('incorrect_count')->default(0);
            $table->unsignedSmallInteger('unanswered_count')->default(0);
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->unsignedInteger('time_used_seconds')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('simulation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            // Orden en que se muestran las alternativas (ids), si se aleatorizaron.
            $table->json('alternative_order');
            $table->foreignId('selected_alternative_id')->nullable()->constrained('alternatives')->nullOnDelete();
            $table->char('selected_label', 1)->nullable();
            $table->boolean('flagged')->default(false);
            $table->boolean('is_correct')->nullable();
            $table->timestamp('answered_at')->nullable();
            // Copia de la pregunta al iniciar el simulacro.
            $table->unsignedInteger('question_version');
            $table->json('question_snapshot');
            $table->timestamps();

            $table->unique(['simulation_attempt_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulation_items');
        Schema::dropIfExists('simulation_attempts');
        Schema::dropIfExists('exam_question');
        Schema::dropIfExists('exams');
    }
};
