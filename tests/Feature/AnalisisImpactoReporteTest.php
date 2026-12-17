<?php

namespace Tests\Feature;

use App\Models\AnalisisImpactoRiesgo;
use App\Models\Hallazgo;
use App\Models\Riesgo;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalisisImpactoReporteTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;
    private User $admin;
    private Riesgo $riesgo;

    protected function setUp(): void
    {
        parent::setUp();
        $unidad = Unidad::create(['nombre' => 'Mesa de Entradas', 'email' => 'mesa@test.com']);

        $this->usuario = User::factory()->create(['unidad_id' => $unidad->id]);
        $this->usuario->forceFill(['rol' => 'User', 'aprobado' => true])->save();
        $this->admin = User::factory()->create(['unidad_id' => $unidad->id]);
        $this->admin->forceFill(['rol' => 'Admin', 'aprobado' => true])->save();

        $this->riesgo = Riesgo::create([
            'fecha_identificacion' => '2026-12-01', 'objetivo_afectado' => 'Plazos', 'descripcion' => 'Demora en resolución',
            'fuente_causa' => 'Falta de personal', 'evento_consecuencia' => 'Vencimientos', 'proceso_proyecto' => 'Expedientes',
            'fuente_identificacion' => 'Auditoría', 'responsable' => 'Jefe', 'severidad' => 2, 'probabilidad' => 2,
        ]);
    }

    private function reporte(array $analisis): array
    {
        return array_merge([
            'clasificacion' => 'NC',
            'desvio_detectado' => 'Se vencieron 3 plazos en la semana',
            'fecha_analisis' => today()->format('Y-m-d'),
            'justificacion_impacto' => 'Evaluación realizada por el responsable de la unidad',
        ], $analisis);
    }

    public function test_admin_ve_el_analisis_con_riesgos_activos(): void
    {
        $this->actingAs($this->admin)->get(route('reportes.create'))->assertOk()->assertSee('R-001')->assertSee('Análisis de impacto en riesgos');
    }

    public function test_sin_impacto_documenta_justificacion(): void
    {
        $this->actingAs($this->admin)->post(route('reportes.store'), $this->reporte(['impacta_riesgo' => 0]))
            ->assertRedirect(route('reportes.index'));

        $a = AnalisisImpactoRiesgo::first();
        $this->assertFalse($a->impacta);
        $this->assertSame('Sin impacto en riesgos', $a->resultado);
        $this->assertSame('No requiere acción', $a->estado_gestion);
        $this->assertSame($this->admin->id, $a->user_id);
        $this->assertSame('Reporte diario', $a->fuente);
    }

    public function test_impacto_exige_riesgo_y_accion(): void
    {
        $this->actingAs($this->admin)->post(route('reportes.store'), $this->reporte(['impacta_riesgo' => 1]))
            ->assertSessionHasErrors(['accion_riesgo', 'riesgo_id']);
        $this->assertDatabaseCount('hallazgos', 0);
    }

    public function test_impacto_reevaluar_queda_pendiente_y_se_atiende_al_reevaluar(): void
    {
        $this->actingAs($this->admin)->post(route('reportes.store'), $this->reporte([
            'impacta_riesgo' => 1, 'accion_riesgo' => 'reevaluar', 'riesgo_id' => $this->riesgo->id,
        ]))->assertRedirect();

        $a = AnalisisImpactoRiesgo::first();
        $this->assertSame('Pendiente', $a->estado_gestion);
        $this->assertStringContainsString('R-001', $a->resultado);
        $this->assertDatabaseHas('historial_riesgos', ['riesgo_id' => $this->riesgo->id, 'tipo' => 'Análisis de impacto']);

        // El admin ve el pendiente y reevalúa (subir la ponderación no requiere tratamiento eficaz)
        $this->actingAs($this->admin)->get(route('riesgos.index'))->assertSee('Análisis de impacto pendientes');
        $this->post(route('reevaluaciones.store', $this->riesgo), [
            'fecha' => today()->format('Y-m-d'), 'severidad' => 3, 'probabilidad' => 2,
            'fundamento' => 'El reporte diario evidencia mayor impacto', 'analisis_id' => $a->id,
        ])->assertRedirect();

        $this->assertSame(6, $this->riesgo->fresh()->ponderacion);
        $this->assertSame('Atendido', $a->fresh()->estado_gestion);
        $this->assertDatabaseHas('historial_riesgos', ['riesgo_id' => $this->riesgo->id, 'campo' => 'Clasificación (nivel)', 'valor_anterior' => 'Medio', 'valor_nuevo' => 'Alto']);
    }

    public function test_crear_riesgo_desde_analisis_lo_vincula(): void
    {
        $this->actingAs($this->admin)->post(route('reportes.store'), $this->reporte(['impacta_riesgo' => 1, 'accion_riesgo' => 'crear']))
            ->assertRedirect();
        $a = AnalisisImpactoRiesgo::first();

        $this->actingAs($this->admin)->get(route('riesgos.create', ['analisis' => $a->id]))->assertOk()->assertSee('Se vencieron 3 plazos');
        $this->post(route('riesgos.store'), [
            'fecha_identificacion' => today()->format('Y-m-d'), 'objetivo_afectado' => 'Plazos', 'descripcion' => 'Nuevo riesgo',
            'fuente_causa' => 'X', 'evento_consecuencia' => 'Y', 'proceso_proyecto' => 'Expedientes', 'fuente_identificacion' => 'Evento',
            'responsable' => 'Jefe', 'severidad' => 1, 'probabilidad' => 1, 'analisis_id' => $a->id,
        ])->assertRedirect();

        $nuevo = Riesgo::latest('id')->first();
        $a->refresh();
        $this->assertSame('Atendido', $a->estado_gestion);
        $this->assertSame($nuevo->id, $a->riesgo_id);
    }

    public function test_editar_reporte_actualiza_analisis(): void
    {
        $this->actingAs($this->admin)->post(route('reportes.store'), $this->reporte(['impacta_riesgo' => 0]));
        $hallazgo = Hallazgo::first();

        $this->get(route('reportes.edit', $hallazgo))->assertOk();
        $this->put(route('reportes.update', $hallazgo), $this->reporte([
            'estado' => 'En Proceso', 'impacta_riesgo' => 1, 'accion_riesgo' => 'mantener', 'riesgo_id' => $this->riesgo->id,
        ]))->assertRedirect(route('reportes.index'));

        $a = $hallazgo->analisisImpacto()->first();
        $this->assertTrue($a->impacta);
        $this->assertSame('No requiere acción', $a->estado_gestion);
        $this->get(route('reportes.index'))->assertOk()->assertSee('Mantener el riesgo sin cambios');
    }

    public function test_usuario_no_admin_no_ve_el_analisis_y_puede_guardar(): void
    {
        $this->actingAs($this->usuario)->get(route('reportes.create'))
            ->assertOk()->assertDontSee('cardAnalisisRiesgo', false)->assertDontSee('Análisis de impacto en riesgos');

        $this->post(route('reportes.store'), [
            'clasificacion' => 'OM', 'desvio_detectado' => 'Demora en la atención al público',
        ])->assertRedirect(route('reportes.index'))->assertSessionHasNoErrors();

        $hallazgo = Hallazgo::first();
        $this->assertNotNull($hallazgo);
        $this->assertDatabaseCount('analisis_impacto_riesgo', 0);

        // Al editar tampoco se exige ni se modifica el análisis
        $this->get(route('reportes.edit', $hallazgo))->assertOk()->assertDontSee('cardAnalisisRiesgo', false);
        $this->put(route('reportes.update', $hallazgo), [
            'clasificacion' => 'OM', 'desvio_detectado' => 'Demora corregida', 'estado' => 'En Proceso',
            'impacta_riesgo' => 1, 'accion_riesgo' => 'reevaluar', 'riesgo_id' => $this->riesgo->id,
        ])->assertRedirect(route('reportes.index'))->assertSessionHasNoErrors();

        $this->assertSame('Demora corregida', $hallazgo->fresh()->desvio_detectado);
        $this->assertDatabaseCount('analisis_impacto_riesgo', 0);
        $this->get(route('reportes.index'))->assertOk()->assertDontSee('Impacto en riesgos');
    }
}
