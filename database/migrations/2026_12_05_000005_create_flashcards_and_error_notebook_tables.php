<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3: flashcards con repetición espaciada y cuaderno de errores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flashcard_decks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('flashcards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flashcard_deck_id')->constrained()->restrictOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            // Pregunta relacionada: permite enlazar el cuaderno de errores con la tarjeta.
            $table->foreignId('question_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->text('front');
            $table->text('back');
            $table->string('difficulty', 20)->default('intermedio');
            $table->json('tags')->nullable();
            // no_publicada | publicada | archivada
            $table->string('status', 20)->default('no_publicada')->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Estado de cada tarjeta para cada estudiante (programación del próximo repaso).
        Schema::create('flashcard_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flashcard_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('repetitions')->default(0);
            $table->decimal('ease', 4, 2)->default(2.5);
            $table->unsignedSmallInteger('interval_days')->default(0);
            $table->unsignedSmallInteger('lapses')->default(0);
            $table->string('last_rating', 12)->nullable();
            $table->timestamp('due_at')->index();
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'flashcard_id']);
        });

        // Historial inmutable de repasos.
        Schema::create('flashcard_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flashcard_id')->constrained()->cascadeOnDelete();
            $table->string('rating', 12);
            $table->unsignedSmallInteger('interval_before')->default(0);
            $table->unsignedSmallInteger('interval_after')->default(0);
            $table->decimal('ease_after', 4, 2);
            $table->timestamp('due_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('error_notebook_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('times_wrong')->default(0);
            $table->timestamp('first_wrong_at');
            $table->timestamp('last_wrong_at');
            $table->timestamp('last_correct_at')->nullable();
            $table->boolean('last_attempt_correct')->default(false);
            $table->timestamp('reinforced_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'question_id']);
            $table->index(['user_id', 'reinforced_at']);
        });

        // Lleva al cuaderno los errores registrados antes de esta fase.
        $rows = DB::table('user_answers')
            ->selectRaw('user_id, question_id, COUNT(*) as times_wrong, MIN(created_at) as first_wrong_at, MAX(created_at) as last_wrong_at')
            ->where('is_correct', false)
            ->groupBy('user_id', 'question_id')
            ->get();

        foreach ($rows as $row) {
            $lastCorrect = DB::table('user_answers')
                ->where('user_id', $row->user_id)->where('question_id', $row->question_id)->where('is_correct', true)
                ->max('created_at');
            $lastAnswerCorrect = (bool) DB::table('user_answers')
                ->where('user_id', $row->user_id)->where('question_id', $row->question_id)
                ->orderByDesc('id')->value('is_correct');

            DB::table('error_notebook_entries')->insert([
                'user_id' => $row->user_id,
                'question_id' => $row->question_id,
                'times_wrong' => $row->times_wrong,
                'first_wrong_at' => $row->first_wrong_at,
                'last_wrong_at' => $row->last_wrong_at,
                'last_correct_at' => $lastCorrect,
                'last_attempt_correct' => $lastAnswerCorrect,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('error_notebook_entries');
        Schema::dropIfExists('flashcard_reviews');
        Schema::dropIfExists('flashcard_progress');
        Schema::dropIfExists('flashcards');
        Schema::dropIfExists('flashcard_decks');
    }
};
