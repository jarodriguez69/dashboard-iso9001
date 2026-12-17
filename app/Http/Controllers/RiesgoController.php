<?php

namespace App\Http\Controllers;

use App\Http\Requests\RiesgoRequest;
use App\Models\AnalisisImpactoRiesgo;
use App\Models\HistorialRiesgo;
use App\Models\Riesgo;
use App\Models\Unidad;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RiesgoController extends Controller
{
    public function index(Request $request)
    {
        // Por defecto se ven los activos; los dados de baja se conservan como antecedente histórico
        $filtro = $request->query('estado', 'Activo');

        $riesgos = Riesgo::with('unidad')
            ->withCount(['tratamientos as tratamientos_vigentes_count' => fn ($q) => $q->where('estado', '!=', 'Cancelado')])
            ->when($filtro === 'Activo', fn ($q) => $q->where('estado', 'Activo'))
            ->when($filtro === 'Baja', fn ($q) => $q->whereIn('estado', Riesgo::ESTADOS_BAJA))
            ->orderByDesc('ponderacion')
            ->orderByDesc('fecha_identificacion')
            ->get();

        // Contadores y matriz de calor: solo riesgos activos
        $activos = $filtro === 'Activo' ? $riesgos : Riesgo::activos()->get(['id', 'severidad', 'probabilidad', 'ponderacion']);
        $matriz = [];
        foreach ($activos as $r) {
            $matriz[$r->severidad][$r->probabilidad] = ($matriz[$r->severidad][$r->probabilidad] ?? 0) + 1;
        }

        $analisisPendientes = AnalisisImpactoRiesgo::with('hallazgo.unidad', 'riesgo', 'user')
            ->where('estado_gestion', 'Pendiente')->orderBy('fecha')->get();

        return view('riesgos.index', compact('riesgos', 'activos', 'matriz', 'filtro', 'analisisPendientes'));
    }

    public function create(Request $request)
    {
        $riesgo = new Riesgo(['fecha_identificacion' => now()]);
        $analisis = null;
        $antecedente = null;

        // Nuevo registro vinculado con los antecedentes de un riesgo dado de baja
        if ($request->filled('antecedente')) {
            $antecedente = Riesgo::findOrFail($request->query('antecedente'));
            $riesgo->fill($antecedente->only([
                'objetivo_afectado', 'descripcion', 'fuente_causa', 'evento_consecuencia', 'unidad_id',
                'proceso_proyecto', 'controles_existentes', 'responsable', 'informacion_evidencias',
            ]));
            $riesgo->riesgo_antecedente_id = $antecedente->id;
        }

        // Alta originada en el análisis de impacto de un reporte diario
        if ($request->filled('analisis')) {
            $analisis = AnalisisImpactoRiesgo::with('hallazgo')->findOrFail($request->query('analisis'));
            $riesgo->fill([
                'fuente_identificacion' => 'Evento',
                'unidad_id' => $riesgo->unidad_id ?? $analisis->hallazgo->unidad_id,
                'informacion_evidencias' => "Reporte diario #{$analisis->hallazgo_id}: {$analisis->hallazgo->desvio_detectado}\n{$analisis->justificacion}",
            ]);
            if ($analisis->riesgo_id && ! $riesgo->riesgo_antecedente_id) {
                $riesgo->riesgo_antecedente_id = $analisis->riesgo_id;
            }
        }

        $unidades = Unidad::orderBy('nombre')->get();
        $antecedentes = Riesgo::orderBy('id')->get(['id', 'descripcion', 'estado']);

        return view('riesgos.create', compact('riesgo', 'unidades', 'analisis', 'antecedente', 'antecedentes'));
    }

    public function store(RiesgoRequest $request)
    {
        $riesgo = DB::transaction(function () use ($request) {
            $riesgo = Riesgo::create(collect($request->validated())->except('analisis_id')->all() + ['user_id' => Auth::id()]);
            $this->atenderAnalisisDesdeRequest($request, $riesgo);

            return $riesgo;
        });

        return redirect()->route('riesgos.index')->with('success', "Riesgo {$riesgo->codigo} registrado correctamente.");
    }

    public function show(Riesgo $riesgo)
    {
        $riesgo->load('unidad', 'user', 'tratamientos', 'reevaluaciones.user', 'reevaluaciones.tratamiento',
            'historial.user', 'analisisImpacto.hallazgo', 'analisisImpacto.user', 'antecedente', 'derivados', 'usuarioBaja');

        return view('riesgos.show', compact('riesgo'));
    }

    public function edit(Request $request, Riesgo $riesgo)
    {
        if (! $riesgo->activo) {
            return $this->noActivo($riesgo);
        }
        $unidades = Unidad::orderBy('nombre')->get();
        $analisis = $request->filled('analisis') ? AnalisisImpactoRiesgo::find($request->query('analisis')) : null;
        $antecedentes = Riesgo::where('id', '!=', $riesgo->id)->orderBy('id')->get(['id', 'descripcion', 'estado']);

        return view('riesgos.edit', compact('riesgo', 'unidades', 'analisis', 'antecedentes'));
    }

    public function update(RiesgoRequest $request, Riesgo $riesgo)
    {
        if (! $riesgo->activo) {
            return $this->noActivo($riesgo);
        }

        DB::transaction(function () use ($request, $riesgo) {
            $riesgo->update(collect($request->validated())->except('analisis_id')->all());
            $this->atenderAnalisisDesdeRequest($request, $riesgo);
        });

        return redirect()->route('riesgos.show', $riesgo)->with('success', 'Riesgo actualizado correctamente.');
    }

    /** Baja lógica: el registro y su historial se conservan. */
    public function darDeBaja(Request $request, Riesgo $riesgo)
    {
        if (! $riesgo->activo) {
            return $this->noActivo($riesgo);
        }

        $datos = $request->validate([
            'estado' => ['required', Rule::in(Riesgo::ESTADOS_BAJA)],
            'fecha_baja' => ['required', 'date', 'before_or_equal:today'],
            'motivo_baja' => ['required', 'string', 'min:10'],
            'aprobacion_baja' => ['nullable', 'string', 'max:255'],
        ], [], ['motivo_baja' => 'motivo', 'fecha_baja' => 'fecha de baja', 'aprobacion_baja' => 'aprobación']);

        DB::transaction(function () use ($riesgo, $datos) {
            // Los tratamientos en marcha dejan de tener sentido y se cancelan (queda en el historial)
            foreach ($riesgo->tratamientos()->activos()->get() as $tratamiento) {
                $tratamiento->update(['estado' => 'Cancelado']);
            }

            $riesgo->forceFill($datos + ['baja_user_id' => Auth::id()])->save();

            HistorialRiesgo::registrar($riesgo->id, 'Baja',
                "{$datos['estado']} el " . \Illuminate\Support\Carbon::parse($datos['fecha_baja'])->format('d/m/Y')
                . ". Motivo: {$datos['motivo_baja']}"
                . (! empty($datos['aprobacion_baja']) ? ". Aprobado por: {$datos['aprobacion_baja']}" : ''));
        });

        return redirect()->route('riesgos.show', $riesgo)->with('success', "El riesgo quedó en estado «{$datos['estado']}». Su registro e historial se conservan.");
    }

    public function reactivar(Request $request, Riesgo $riesgo)
    {
        if ($riesgo->activo) {
            return redirect()->route('riesgos.show', $riesgo);
        }

        $datos = $request->validate(['motivo_reactivacion' => ['required', 'string', 'min:10']], [], ['motivo_reactivacion' => 'motivo de reactivación']);

        DB::transaction(function () use ($riesgo, $datos) {
            $anterior = "{$riesgo->estado} desde el " . optional($riesgo->fecha_baja)->format('d/m/Y') . " (motivo: {$riesgo->motivo_baja})";
            $riesgo->forceFill([
                'estado' => 'Activo', 'fecha_baja' => null, 'motivo_baja' => null, 'aprobacion_baja' => null, 'baja_user_id' => null,
            ])->save();

            HistorialRiesgo::registrar($riesgo->id, 'Reactivación', "Reactivado. Estaba {$anterior}. Fundamento: {$datos['motivo_reactivacion']}");
        });

        return redirect()->route('riesgos.show', $riesgo)->with('success', 'Riesgo reactivado. Revisá si corresponde reevaluarlo.');
    }

    /** Cierra un análisis de impacto pendiente (p. ej. cuando se decidió reevaluar o modificar y ya se hizo). */
    public function atenderAnalisis(AnalisisImpactoRiesgo $analisis)
    {
        $analisis->atender();

        return back()->with('success', "Análisis del reporte diario #{$analisis->hallazgo_id} marcado como atendido.");
    }

    private function atenderAnalisisDesdeRequest(Request $request, Riesgo $riesgo): void
    {
        if ($request->filled('analisis_id')) {
            $analisis = AnalisisImpactoRiesgo::find($request->input('analisis_id'));
            if ($analisis && $analisis->estado_gestion === 'Pendiente') {
                $analisis->atender($riesgo);
            }
        }
    }

    private function noActivo(Riesgo $riesgo)
    {
        return redirect()->route('riesgos.show', $riesgo)
            ->with('error', "El riesgo está en estado «{$riesgo->estado}». Reactivalo o generá un nuevo registro vinculado para operar sobre él.");
    }
}
