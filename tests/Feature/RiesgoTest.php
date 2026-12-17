<?php

namespace Tests\Feature;

use App\Models\Riesgo;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiesgoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['rol' => 'Admin', 'aprobado' => true])->save();

        return $user;
    }

    private function datos(array $extra = []): array
    {
        return array_merge([
            'fecha_identificacion' => '2026-12-01',
            'objetivo_afectado' => 'Resolver expedientes en plazo',
            'descripcion' => 'Posible demora en la resolución de expedientes',
            'fuente_causa' => 'Falta de personal capacitado',
            'evento_consecuencia' => 'Vencimiento de plazos procesales',
            'unidad_id' => Unidad::create(['nombre' => 'Mesa de Entradas', 'email' => 'mesa@test.com'])->id,
            'proceso_proyecto' => 'Gestión de expedientes',
            'fuente_identificacion' => 'Auditoría',
            'controles_existentes' => 'Tablero de control semanal',
            'responsable' => 'Jefe de Mesa',
            'informacion_evidencias' => 'Indicador de mora 2026',
            'severidad' => 3,
            'probabilidad' => 2,
        ], $extra);
    }

    public function test_admin_crea_riesgo_y_se_calcula_la_ponderacion(): void
    {
        $this->actingAs($this->admin())
            ->post(route('riesgos.store'), $this->datos(['ponderacion' => 1]))
            ->assertRedirect(route('riesgos.index'));

        $riesgo = Riesgo::first();
        $this->assertSame(6, $riesgo->ponderacion);
        $this->assertSame('Alto', $riesgo->nivel);
    }

    public function test_pantallas_del_mantenedor_se_muestran(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('riesgos.store'), $this->datos());
        $riesgo = Riesgo::first();

        $this->get(route('riesgos.index'))->assertOk()->assertSee('R-001')->assertSee('6 – Alto');
        $this->get(route('riesgos.create'))->assertOk();
        $this->get(route('riesgos.show', $riesgo))->assertOk()->assertSee('Falta de personal capacitado');
        $this->get(route('riesgos.edit', $riesgo))->assertOk();
    }

    public function test_actualiza_sin_cambiar_ponderacion_y_registra_historial(): void
    {
        $this->actingAs($this->admin())->post(route('riesgos.store'), $this->datos());
        $riesgo = Riesgo::first();

        // Editar no modifica la ponderación: solo se cambia con una reevaluación
        $this->put(route('riesgos.update', $riesgo), $this->datos(['severidad' => 1, 'probabilidad' => 2, 'responsable' => 'Otro']))
            ->assertRedirect(route('riesgos.show', $riesgo));
        $this->assertSame(6, $riesgo->fresh()->ponderacion);
        $this->assertSame('Otro', $riesgo->fresh()->responsable);

        $this->assertDatabaseHas('historial_riesgos', ['riesgo_id' => $riesgo->id, 'tipo' => 'Alta']);
        $this->assertDatabaseHas('historial_riesgos', [
            'riesgo_id' => $riesgo->id, 'tipo' => 'Modificación', 'campo' => 'Responsable', 'valor_anterior' => 'Jefe de Mesa', 'valor_nuevo' => 'Otro',
        ]);
        $this->get(route('riesgos.show', $riesgo))->assertOk()->assertSee('Historial cronológico');
    }

    public function test_baja_logica_reactivacion_y_registro_vinculado(): void
    {
        $this->actingAs($this->admin())->post(route('riesgos.store'), $this->datos());
        $riesgo = Riesgo::first();

        // No existe eliminación física
        $this->delete('/riesgos/' . $riesgo->id)->assertStatus(405);

        $this->post(route('riesgos.baja', $riesgo), [
            'estado' => 'Dado de baja', 'fecha_baja' => today()->format('Y-m-d'),
            'motivo_baja' => 'El proceso fue discontinuado', 'aprobacion_baja' => 'Comité de Calidad',
        ])->assertRedirect(route('riesgos.show', $riesgo));

        $riesgo->refresh();
        $this->assertSame('Dado de baja', $riesgo->estado);
        $this->assertDatabaseHas('historial_riesgos', ['riesgo_id' => $riesgo->id, 'tipo' => 'Baja']);

        // Se conserva en el histórico, pero no en los activos; no se puede editar
        $this->get(route('riesgos.index'))->assertDontSee('R-001');
        $this->get(route('riesgos.index', ['estado' => 'Todos']))->assertSee('R-001');
        $this->get(route('riesgos.edit', $riesgo))->assertRedirect(route('riesgos.show', $riesgo));

        // Nuevo registro vinculado con sus antecedentes
        $this->get(route('riesgos.create', ['antecedente' => $riesgo->id]))->assertOk()->assertSee('Falta de personal capacitado');

        $this->post(route('riesgos.reactivar', $riesgo), ['motivo_reactivacion' => 'El proceso volvió a implementarse'])
            ->assertRedirect(route('riesgos.show', $riesgo));
        $this->assertSame('Activo', $riesgo->fresh()->estado);
        $this->assertDatabaseHas('historial_riesgos', ['riesgo_id' => $riesgo->id, 'tipo' => 'Reactivación']);
    }

    public function test_valida_escala_y_ambito(): void
    {
        $this->actingAs($this->admin())
            ->post(route('riesgos.store'), $this->datos(['severidad' => 4, 'unidad_id' => null, 'proceso_proyecto' => null]))
            ->assertSessionHasErrors(['severidad', 'unidad_id', 'proceso_proyecto']);
    }

    public function test_usuario_no_admin_no_accede(): void
    {
        $this->actingAs(User::factory()->create())->get(route('riesgos.index'))->assertForbidden();
    }
}
