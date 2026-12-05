<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Espacio «Para ti»: notas de amor, cartas «Ábrela cuando…», logros con vales
 * y mensajes de ánimo entre los dos.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Ajustes personales (nombres, firma, foto, promesa…).
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('love_notes', function (Blueprint $table) {
            $table->id();
            // bienvenida | animo | logro | noche | fecha | general
            $table->string('trigger', 20)->index();
            $table->text('message');
            // Para «fecha»: día y mes en que aparece (se repite cada año).
            $table->unsignedTinyInteger('day')->nullable();
            $table->unsignedTinyInteger('month')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('love_note_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('love_note_id')->constrained()->cascadeOnDelete();
            $table->string('context', 20);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            // null = se puede abrir cuando quiera; si no, el logro que la desbloquea.
            $table->string('unlock_milestone', 40)->nullable();
            $table->string('color', 20)->default('rosa');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('letter_opens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('letter_id')->constrained()->cascadeOnDelete();
            $table->timestamp('opened_at');

            $table->unique(['user_id', 'letter_id']);
        });

        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('emoji', 16)->default('🎁');
            $table->string('unlock_milestone', 40);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('reward_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reward_id')->constrained()->cascadeOnDelete();
            $table->timestamp('redeemed_at');
            // Cuando él lo cumple.
            $table->timestamp('fulfilled_at')->nullable();

            $table->unique(['user_id', 'reward_id']);
        });

        Schema::create('user_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('milestone', 40);
            $table->timestamp('achieved_at');
            // Ya se le mostró la celebración.
            $table->timestamp('celebrated_at')->nullable();

            $table->unique(['user_id', 'milestone']);
        });

        // «Necesito ánimos» y sus respuestas.
        Schema::create('cheer_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('message')->nullable();
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamp('reply_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['cheer_messages', 'user_milestones', 'reward_redemptions', 'rewards', 'letter_opens', 'letters', 'love_note_views', 'love_notes', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
