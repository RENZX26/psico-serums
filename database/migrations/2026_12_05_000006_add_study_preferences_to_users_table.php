<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4: preferencias de estudio para el plan semanal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Fecha en la que el estudiante planea rendir el examen (opcional).
            $table->date('exam_date')->nullable()->after('weekly_goal');
            // Días por semana que piensa estudiar (1-7).
            $table->unsignedTinyInteger('study_days')->default(5)->after('exam_date');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['exam_date', 'study_days']);
        });
    }
};
