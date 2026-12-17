<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Baja lógica, reactivación y vínculo con antecedentes
        Schema::table('riesgos', function (Blueprint $table) {
            $table->string('estado')->default('Activo')->after('ponderacion'); // Activo, Inactivo, Dado de baja
            $table->date('fecha_baja')->nullable()->after('estado');
            $table->text('motivo_baja')->nullable()->after('fecha_baja');
            $table->string('aprobacion_baja')->nullable()->after('motivo_baja');
            $table->foreignId('baja_user_id')->nullable()->after('aprobacion_baja')->constrained('users')->nullOnDelete();
            $table->foreignId('riesgo_antecedente_id')->nullable()->after('baja_user_id')->constrained('riesgos')->nullOnDelete();
        });

        // Historial cronológico de todas las modificaciones del riesgo
        Schema::create('historial_riesgos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('riesgo_id')->constrained('riesgos')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo');            // Alta, Modificación, Reevaluación, Tratamiento, Baja, Reactivación, Análisis de impacto
            $table->string('campo')->nullable();
            $table->text('valor_anterior')->nullable();
            $table->text('valor_nuevo')->nullable();
            $table->text('detalle')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['riesgo_id', 'created_at']);
        });

        // Análisis de impacto en riesgos de cada reporte diario / desvío
        Schema::create('analisis_impacto_riesgo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hallazgo_id')->unique()->constrained('hallazgos')->cascadeOnDelete();
            $table->boolean('impacta');
            $table->foreignId('riesgo_id')->nullable()->constrained('riesgos')->nullOnDelete();
            $table->string('accion')->nullable();        // crear, modificar, reevaluar, mantener
            $table->text('justificacion');               // evaluación y justificación del análisis
            $table->date('fecha');
            $table->string('fuente')->default('Reporte diario');
            $table->string('resultado');                 // resumen del resultado del análisis
            $table->string('estado_gestion');            // Pendiente, Atendido, No requiere acción
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // responsable del análisis
            $table->foreignId('atendido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('atendido_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analisis_impacto_riesgo');
        Schema::dropIfExists('historial_riesgos');
        Schema::table('riesgos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('riesgo_antecedente_id');
            $table->dropConstrainedForeignId('baja_user_id');
            $table->dropColumn(['estado', 'fecha_baja', 'motivo_baja', 'aprobacion_baja']);
        });
    }
};
