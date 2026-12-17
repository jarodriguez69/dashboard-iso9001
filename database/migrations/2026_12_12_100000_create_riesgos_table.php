<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riesgos', function (Blueprint $table) {
            $table->id();
            $table->date('fecha_identificacion');
            $table->text('objetivo_afectado');
            $table->text('descripcion');
            $table->text('fuente_causa');
            $table->text('evento_consecuencia');

            // Ámbito: unidad de la organización y/o proceso/proyecto asociado
            $table->foreignId('unidad_id')->nullable()->constrained('unidades')->nullOnDelete();
            $table->string('proceso_proyecto')->nullable();

            $table->string('fuente_identificacion'); // Planificación, Auditoría, Evento, Indicador, Revisión, Cambio, Otra
            $table->text('controles_existentes')->nullable();
            $table->string('responsable');
            $table->text('informacion_evidencias')->nullable();

            // Ponderación: severidad x probabilidad (escala 1-3)
            $table->unsignedTinyInteger('severidad');
            $table->unsignedTinyInteger('probabilidad');
            $table->unsignedTinyInteger('ponderacion');

            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riesgos');
    }
};
