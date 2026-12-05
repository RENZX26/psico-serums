<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo académico: áreas, temas (con subtemas mediante parent_id) y fuentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            // Si tiene parent_id es un subtema del tema padre.
            $table->foreignId('parent_id')->nullable()->constrained('topics')->restrictOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['area_id', 'slug']);
        });

        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type', 30)->default('elaboracion_propia');
            $table->string('author')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->text('reference')->nullable();
            $table->string('url', 500)->nullable();
            // Condiciones o permiso de uso del material de terceros.
            $table->text('usage_rights')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sources');
        Schema::dropIfExists('topics');
        Schema::dropIfExists('areas');
    }
};
