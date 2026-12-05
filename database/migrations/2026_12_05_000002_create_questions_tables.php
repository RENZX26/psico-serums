<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            // Identificador estable que no cambia aunque se edite la pregunta.
            $table->uuid('uuid')->unique();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->foreignId('topic_id')->constrained('topics')->restrictOnDelete();
            $table->foreignId('subtopic_id')->nullable()->constrained('topics')->nullOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();

            $table->string('type', 30)->default('opcion_unica');
            $table->text('statement');
            $table->text('explanation')->nullable();
            $table->string('difficulty', 20)->default('intermedio')->index();

            // Convocatoria o procedencia (p. ej. "SERUMS 2024-I"), si corresponde.
            $table->string('provenance')->nullable();
            $table->string('verification_status', 30)->default('propia');
            $table->string('editorial_status', 20)->default('borrador')->index();
            $table->string('publication_status', 20)->default('no_publicada')->index();

            // Sube cada vez que cambia el contenido académico.
            $table->unsignedInteger('version')->default(1);
            // Huella del enunciado normalizado para detectar duplicados.
            $table->char('content_hash', 64)->index();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('alternatives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->char('label', 1);
            $table->text('text');
            $table->boolean('is_correct')->default(false);
            // Por qué esta alternativa es incorrecta (opcional).
            $table->text('justification')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['question_id', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alternatives');
        Schema::dropIfExists('questions');
    }
};
