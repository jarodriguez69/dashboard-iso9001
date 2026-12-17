<?php

namespace App\Http\Controllers;

use App\Models\AnalisisImpactoRiesgo;
use App\Models\ReevaluacionRiesgo;
use App\Models\Riesgo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReevaluacionRiesgoController extends Controller
{
    public function create(Request $request, Riesgo $riesgo)
    {
        if (! $riesgo->activo) {
            return redirect()->route('riesgos.show', $riesgo)->with('error', "No se puede reevaluar un riesgo en estado «{$riesgo->estado}». Reactivalo primero.");
        }
        $tratamientosEficaces = $riesgo->tratamientos()->where('resultado_eficacia', 'Eficaz')->get();

        $analisisId = $request->query('analisis');

        return view('riesgos.reevaluar', compact('riesgo', 'tratamientosEficaces', 'analisisId'));
    }

    /**
     * La ponderación solo cambia mediante una reevaluación documentada.
     * Para reducirla se exige un tratamiento del riesgo con eficacia comprobada.
     */
    public function store(Request $request, Riesgo $riesgo)
    {
        if (! $riesgo->activo) {
            return redirect()->route('riesgos.show', $riesgo)->with('error', "No se puede reevaluar un riesgo en estado «{$riesgo->estado}». Reactivalo primero.");
        }
        $datos = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'severidad' => ['required', 'integer', 'between:1,3'],
            'probabilidad' => ['required', 'integer', 'between:1,3'],
            'fundamento' => ['required', 'string', 'min:20'],
            'tratamiento_riesgo_id' => [
                'nullable',
                Rule::exists('tratamientos_riesgo', 'id')->where('riesgo_id', $riesgo->id)->where('resultado_eficacia', 'Eficaz'),
            ],
            'evidencia' => ['nullable', 'file', 'max:10240', 'mimes:' . AvanceTratamientoController::MIMES],
        ], [
            'tratamiento_riesgo_id.exists' => 'El tratamiento seleccionado no pertenece a este riesgo o no tiene eficacia comprobada.',
        ], [
            'fundamento' => 'fundamento / evidencias de eficacia',
            'tratamiento_riesgo_id' => 'tratamiento eficaz',
        ]);

        $nueva = $datos['severidad'] * $datos['probabilidad'];

        if ($nueva < $riesgo->ponderacion && empty($datos['tratamiento_riesgo_id'])) {
            return back()->withInput()->withErrors([
                'tratamiento_riesgo_id' => 'Para reducir la ponderación debe vincular un tratamiento cuya eficacia haya sido evaluada como "Eficaz".',
            ]);
        }

        DB::transaction(function () use ($request, $riesgo, $datos, $nueva) {
            $registro = [
                'tratamiento_riesgo_id' => $datos['tratamiento_riesgo_id'] ?? null,
                'fecha' => $datos['fecha'],
                'severidad_anterior' => $riesgo->severidad,
                'probabilidad_anterior' => $riesgo->probabilidad,
                'ponderacion_anterior' => $riesgo->ponderacion,
                'severidad_nueva' => $datos['severidad'],
                'probabilidad_nueva' => $datos['probabilidad'],
                'ponderacion_nueva' => $nueva,
                'fundamento' => $datos['fundamento'],
                'user_id' => Auth::id(),
            ];

            if ($request->hasFile('evidencia')) {
                $archivo = $request->file('evidencia');
                $registro['evidencia_path'] = $archivo->store("evidencias/reevaluaciones/{$riesgo->id}", 'local');
                $registro['evidencia_nombre'] = $archivo->getClientOriginalName();
            }

            $riesgo->reevaluaciones()->create($registro);
            $riesgo->update(['severidad' => $datos['severidad'], 'probabilidad' => $datos['probabilidad']]);

            // Si la reevaluación responde al análisis de impacto de un reporte diario, se da por atendido
            if ($request->filled('analisis_id')) {
                $analisis = AnalisisImpactoRiesgo::where('riesgo_id', $riesgo->id)->find($request->input('analisis_id'));
                if ($analisis && $analisis->estado_gestion === 'Pendiente') {
                    $analisis->atender($riesgo);
                }
            }
        });

        return redirect()->route('riesgos.show', $riesgo)->with('success', 'Reevaluación registrada. Ponderación vigente: ' . $nueva . '.');
    }

    public function evidencia(ReevaluacionRiesgo $reevaluacion)
    {
        abort_unless($reevaluacion->evidencia_path && Storage::disk('local')->exists($reevaluacion->evidencia_path), 404);

        return Storage::disk('local')->download($reevaluacion->evidencia_path, $reevaluacion->evidencia_nombre);
    }
}
