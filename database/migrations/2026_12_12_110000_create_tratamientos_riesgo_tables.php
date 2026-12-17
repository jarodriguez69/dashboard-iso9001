<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tratamientos_riesgo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('riesgo_id')->constrained('riesgos')->cascadeOnDelete();

            $table->string('estrategia'); // ver TratamientoRiesgo::ESTRATEGIAS
            $table->text('justificacion_seleccion'); // beneficios, costos, recursos, obligaciones, efectos sobre otros objetivos
            $table->text('objetivo_resultado');      // objetivo y resultado esperado
            $table->text('acciones_controles');      // acciones y controles a implementar o modificar

            $table->string('responsable');
            $table->string('autoridad_aprobacion')->nullable();
            $table->date('fecha_aprobacion')->nullable();

            $table->text('recursos')->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_limite');            // plazo de implementación

            $table->text('indicadores_seguimiento'); // indicadores, evidencias y mecanismos de seguimiento
            $table->text('riesgos_secundarios')->nullable();

            $table->date('fecha_evaluacion_eficacia'); // fecha prevista para evaluar eficacia
            $table->text('criterio_eficacia');

            $table->string('estado')->default('Planificado'); // Planificado, En curso, Implementado, Cancelado
            $table->unsignedTinyInteger('porcentaje_avance')->default(0);

            // Resultado de la evaluación de eficacia
            $table->string('resultado_eficacia')->nullable(); // Eficaz, No eficaz
            $table->date('fecha_eficacia_real')->nullable();
            $table->text('conclusion_eficacia')->nullable();

            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('avances_tratamiento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tratamiento_riesgo_id')->constrained('tratamientos_riesgo')->cascadeOnDelete();
            $table->date('fecha');
            $table->text('descripcion');
            $table->unsignedTinyInteger('porcentaje');
            $table->string('evidencia_path')->nullable();
            $table->string('evidencia_nombre')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reevaluaciones_riesgo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('riesgo_id')->constrained('riesgos')->cascadeOnDelete();
            $table->foreignId('tratamiento_riesgo_id')->nullable()->constrained('tratamientos_riesgo')->nullOnDelete();
            $table->date('fecha');
            $table->unsignedTinyInteger('severidad_anterior');
            $table->unsignedTinyInteger('probabilidad_anterior');
            $table->unsignedTinyInteger('ponderacion_anterior');
            $table->unsignedTinyInteger('severidad_nueva');
            $table->unsignedTinyInteger('probabilidad_nueva');
            $table->unsignedTinyInteger('ponderacion_nueva');
            $table->text('fundamento'); // evidencias de funcionamiento y eficacia de los controles
            $table->string('evidencia_path')->nullable();
            $table->string('evidencia_nombre')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reevaluaciones_riesgo');
        Schema::dropIfExists('avances_tratamiento');
        Schema::dropIfExists('tratamientos_riesgo');
    }
};
