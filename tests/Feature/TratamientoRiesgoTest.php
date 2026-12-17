<?php

namespace Tests\Feature;

use App\Models\Riesgo;
use App\Models\TratamientoRiesgo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TratamientoRiesgoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Riesgo $riesgo;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['rol' => 'Admin', 'aprobado' => true])->save();
        $this->actingAs($this->admin);

        $this->riesgo = Riesgo::create([
            'fecha_identificacion' => '2026-12-01',
            'objetivo_afectado' => 'Resolver en plazo',
            'descripcion' => 'Demora en resolución',
            'fuente_causa' => 'Falta de personal',
            'evento_consecuencia' => 'Vencimiento de plazos',
            'proceso_proyecto' => 'Gestión de expedientes',
            'fuente_identificacion' => 'Auditoría',
            'responsable' => 'Jefe',
            'severidad' => 3,
            'probabilidad' => 3,
        ]);
    }

    private function datosTratamiento(array $extra = []): array
    {
        return array_merge([
            'estrategia' => 'modificar_probabilidad',
            'justificacion_seleccion' => 'Bajo costo, alto beneficio',
            'objetivo_resultado' => 'Reducir la mora a cero',
            'acciones_controles' => 'Capacitación y tablero semanal',
            'responsable' => 'Jefe de Mesa',
            'fecha_inicio' => today()->format('Y-m-d'),
            'fecha_limite' => today()->addMonth()->format('Y-m-d'),
            'indicadores_seguimiento' => 'Indicador de mora mensual',
            'fecha_evaluacion_eficacia' => today()->addMonths(3)->format('Y-m-d'),
            'criterio_eficacia' => 'Mora < 5% por 3 meses',
        ], $extra);
    }

    public function test_crea_tratamiento_y_muestra_pantallas(): void
    {
        $this->post(route('riesgos.tratamientos.store', $this->riesgo), $this->datosTratamiento())->assertRedirect();
        $t = TratamientoRiesgo::first();

        $this->assertSame('Planificado', $t->estado);
        $this->get(route('tratamientos.show', $t))->assertOk()->assertSee('T-001');
        $this->get(route('tratamientos.edit', $t))->assertOk();
        $this->get(route('riesgos.tratamientos.create', $this->riesgo))->assertOk();
        $this->get(route('tratamientos.index'))->assertOk()->assertSee('Modificar la probabilidad');
        $this->get(route('riesgos.show', $this->riesgo))->assertOk()->assertSee('T-001');
        $this->get(route('reevaluaciones.create', $this->riesgo))->assertOk();
        $this->get(route('riesgos.edit', $this->riesgo))->assertOk()->assertSee('reevaluación');
    }

    public function test_aceptar_requiere_autoridad_competente(): void
    {
        $this->post(route('riesgos.tratamientos.store', $this->riesgo), $this->datosTratamiento(['estrategia' => 'aceptar']))
            ->assertSessionHasErrors(['autoridad_aprobacion', 'fecha_aprobacion']);
    }

    public function test_avances_con_evidencia_no_cambian_ponderacion(): void
    {
        $this->post(route('riesgos.tratamientos.store', $this->riesgo), $this->datosTratamiento());
        $t = TratamientoRiesgo::first();

        $this->post(route('avances.store', $t), [
            'fecha' => today()->format('Y-m-d'), 'descripcion' => 'Capacitación realizada', 'porcentaje' => 100,
            'evidencia' => UploadedFile::fake()->create('acta.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $t->refresh();
        $avance = $t->avances->first();
        $this->assertSame('Implementado', $t->estado);
        Storage::disk('local')->assertExists($avance->evidencia_path);
        $this->get(route('avances.evidencia', $avance))->assertOk();
        $this->assertSame(9, $this->riesgo->fresh()->ponderacion);
    }

    public function test_reducir_ponderacion_exige_tratamiento_eficaz(): void
    {
        $this->post(route('riesgos.tratamientos.store', $this->riesgo), $this->datosTratamiento());
        $t = TratamientoRiesgo::first();

        // Sin tratamiento eficaz no se puede reducir
        $this->post(route('reevaluaciones.store', $this->riesgo), [
            'fecha' => today()->format('Y-m-d'), 'severidad' => 2, 'probabilidad' => 1,
            'fundamento' => 'La mora bajó durante el último trimestre',
        ])->assertSessionHasErrors('tratamiento_riesgo_id');
        $this->assertSame(9, $this->riesgo->fresh()->ponderacion);

        // No se puede evaluar eficacia si no está implementado
        $this->post(route('tratamientos.eficacia', $t), [
            'resultado_eficacia' => 'Eficaz', 'fecha_eficacia_real' => today()->format('Y-m-d'), 'conclusion_eficacia' => 'OK',
        ]);
        $this->assertNull($t->fresh()->resultado_eficacia);

        $t->update(['estado' => 'Implementado', 'porcentaje_avance' => 100]);
        $this->post(route('tratamientos.eficacia', $t), [
            'resultado_eficacia' => 'Eficaz', 'fecha_eficacia_real' => today()->format('Y-m-d'), 'conclusion_eficacia' => 'Mora 2% por 3 meses',
        ])->assertRedirect();

        $this->post(route('reevaluaciones.store', $this->riesgo), [
            'fecha' => today()->format('Y-m-d'), 'severidad' => 2, 'probabilidad' => 1,
            'fundamento' => 'La mora bajó durante el último trimestre', 'tratamiento_riesgo_id' => $t->id,
        ])->assertRedirect(route('riesgos.show', $this->riesgo));

        $this->assertSame(2, $this->riesgo->fresh()->ponderacion);
        $this->assertDatabaseHas('reevaluaciones_riesgo', ['ponderacion_anterior' => 9, 'ponderacion_nueva' => 2]);
    }

    public function test_alertas_de_vencimiento(): void
    {
        $this->post(route('riesgos.tratamientos.store', $this->riesgo), $this->datosTratamiento());
        TratamientoRiesgo::first()->update(['fecha_inicio' => today()->subMonths(2), 'fecha_limite' => today()->subDay()]);

        $this->assertSame(1, TratamientoRiesgo::vencidos()->count());
        $this->get(route('tratamientos.index'))->assertOk()->assertSee('Vencido');
    }

    public function test_riesgo_alto_sin_tratamiento_aparece_en_alertas(): void
    {
        $this->get(route('tratamientos.index'))->assertOk()->assertSee('Riesgos altos sin tratamiento')->assertSee('R-001');
    }
}
