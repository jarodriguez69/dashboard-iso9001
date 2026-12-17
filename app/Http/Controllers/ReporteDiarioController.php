<?php

namespace App\Http\Controllers;

use App\Models\AnalisisImpactoRiesgo;
use App\Models\Hallazgo;
use App\Models\Riesgo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ReporteDiarioController extends Controller
{
    public function index()
    {
        // Preparamos la consulta base
        $query = Hallazgo::with('analisisImpacto.riesgo')->where('origen', 'Reporte Diario')->latest();

        // Si NO es Admin, filtramos para que solo vea su propia unidad
        if (Auth::user()->rol !== 'Admin') {
            $query->where('unidad_id', Auth::user()->unidad_id);
        }

        $hallazgos = $query->get();
                             
        return view('reportes_diarios.index', compact('hallazgos'));
    }

    public function create()
    {
        $riesgos = $this->esAdmin() ? $this->riesgosSeleccionables() : collect();

        return view('reportes_diarios.create', compact('riesgos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'clasificacion' => 'required|in:NC,OM,OB,FO',
            'clausula' => 'nullable|string|max:255',
            'desvio_detectado' => 'required|string',
        ] + $this->reglasAnalisis($request), [], $this->atributosAnalisis());

        try {
            DB::transaction(function () use ($request) {
                // Guardamos el hallazgo inyectando automáticamente los datos de contexto
                $hallazgo = Hallazgo::create([
                    'origen' => 'Reporte Diario',
                    'unidad_id' => Auth::user()->unidad_id,
                    'auditoria_id' => null, // No pertenece a ninguna auditoría
                    'clasificacion' => $request->clasificacion,
                    'clausula' => $request->clausula,
                    'desvio_detectado' => $request->desvio_detectado,
                    'estado' => 'Abierto', // Estado inicial por defecto
                ]);

                $this->guardarAnalisis($request, $hallazgo);
            });

            return redirect()->route('reportes.index')->with('success', 'Reporte registrado exitosamente para la Mejora Continua.');
        } catch (\Exception $e) {
            Log::error("Error al guardar el reporte: " . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Error al guardar el reporte: ' . $e->getMessage());
        }
    }

    // Funciones de edición limitadas a la propia unidad
    public function edit(Hallazgo $reporte)
    {
        // Bloqueamos SOLO si no es Admin Y tampoco pertenece a esa unidad
        if (Auth::user()->rol !== 'Admin' && $reporte->unidad_id !== Auth::user()->unidad_id) {
            abort(403, 'No tienes permiso para editar este reporte.');
        }

        $reporte->load('analisisImpacto');
        $riesgos = $this->esAdmin() ? $this->riesgosSeleccionables($reporte->analisisImpacto?->riesgo_id) : collect();

        return view('reportes_diarios.edit', compact('reporte', 'riesgos'));
    }

    public function update(Request $request, Hallazgo $reporte)
    {
        if (Auth::user()->rol !== 'Admin' && $reporte->unidad_id !== Auth::user()->unidad_id) {
            abort(403);
        }

        $request->validate([
            'clasificacion' => 'required|in:NC,OM,OB,FO',
            'clausula' => 'nullable|string|max:255',
            'desvio_detectado' => 'required|string',
            'estado' => 'required|in:Abierto,En Proceso,Cerrado',
        ] + $this->reglasAnalisis($request, $reporte), [], $this->atributosAnalisis());

        DB::transaction(function () use ($request, $reporte) {
            $reporte->update($request->only((new Hallazgo)->getFillable()));
            $this->guardarAnalisis($request, $reporte);
        });

        return redirect()->route('reportes.index')->with('success', 'Reporte actualizado.');
    }

    // --- Análisis de impacto en riesgos ---

    /** Riesgos activos que se pueden vincular (más el ya vinculado, aunque hoy esté de baja). */
    private function riesgosSeleccionables(?int $incluirId = null)
    {
        return Riesgo::query()
            ->where(fn ($q) => $q->where('estado', 'Activo')->when($incluirId, fn ($q) => $q->orWhere('id', $incluirId)))
            ->orderBy('id')
            ->get(['id', 'descripcion', 'ponderacion', 'estado']);
    }

    private function esAdmin(): bool
    {
        return Auth::user()?->rol === 'Admin';
    }

    private function reglasAnalisis(Request $request, ?Hallazgo $reporte = null): array
    {
        // Solo el Admin completa el análisis de impacto: para el resto no se exige
        if (! $this->esAdmin()) {
            return [];
        }

        $vinculadoActual = $reporte?->analisisImpacto?->riesgo_id;

        return [
            'impacta_riesgo' => ['required', 'boolean'],
            'accion_riesgo' => ['nullable', 'required_if:impacta_riesgo,1', Rule::in(array_keys(AnalisisImpactoRiesgo::ACCIONES))],
            'riesgo_id' => [
                'nullable',
                // Para crear un riesgo nuevo, vincular un existente es opcional (antecedente)
                Rule::requiredIf(fn () => $request->boolean('impacta_riesgo') && $request->input('accion_riesgo') !== 'crear'),
                Rule::exists('riesgos', 'id')->where(fn ($q) => $q->where('estado', 'Activo')->when($vinculadoActual, fn ($q) => $q->orWhere('id', $vinculadoActual))),
            ],
            'justificacion_impacto' => ['required', 'string', 'min:10'],
            'fecha_analisis' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    private function atributosAnalisis(): array
    {
        return [
            'impacta_riesgo' => '¿impacta en un riesgo?',
            'accion_riesgo' => 'acción sobre el riesgo',
            'riesgo_id' => 'riesgo',
            'justificacion_impacto' => 'evaluación y justificación',
            'fecha_analisis' => 'fecha del análisis',
        ];
    }

    private function guardarAnalisis(Request $request, Hallazgo $hallazgo): void
    {
        if (! $this->esAdmin()) {
            return; // Un usuario no Admin nunca crea ni modifica el análisis
        }

        $analisis = $hallazgo->analisisImpacto()->firstOrNew();
        $analisis->fill([
            'impacta' => $request->boolean('impacta_riesgo'),
            'accion' => $request->input('accion_riesgo'),
            'riesgo_id' => $request->input('riesgo_id') ?: null,
            'justificacion' => $request->input('justificacion_impacto'),
            'fecha' => $request->input('fecha_analisis'),
            'fuente' => 'Reporte diario',
        ]);
        // El responsable del análisis es quien lo registra o lo modifica
        if (! $analisis->exists || $analisis->isDirty()) {
            $analisis->user_id = Auth::id();
        }
        $analisis->save();
    }
}
