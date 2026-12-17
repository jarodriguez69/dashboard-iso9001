<?php

namespace App\Http\Controllers;

use App\Http\Requests\TratamientoRiesgoRequest;
use App\Models\Riesgo;
use App\Models\TratamientoRiesgo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TratamientoRiesgoController extends Controller
{
    /** Plan de tratamiento: todos los tratamientos, priorizando los riesgos críticos. */
    public function index()
    {
        $tratamientos = TratamientoRiesgo::with('riesgo.unidad')
            ->join('riesgos', 'riesgos.id', '=', 'tratamientos_riesgo.riesgo_id')
            ->select('tratamientos_riesgo.*')
            ->orderByRaw("CASE WHEN tratamientos_riesgo.estado IN ('Planificado','En curso') THEN 0 ELSE 1 END")
            ->orderByDesc('riesgos.ponderacion')
            ->orderBy('tratamientos_riesgo.fecha_limite')
            ->get();

        $alertas = [
            'vencidos' => TratamientoRiesgo::vencidos()->with('riesgo')->orderBy('fecha_limite')->get(),
            'proximos' => TratamientoRiesgo::proximosAVencer()->with('riesgo')->orderBy('fecha_limite')->get(),
            'eficacia' => TratamientoRiesgo::eficaciaPendienteVencida()->with('riesgo')->orderBy('fecha_evaluacion_eficacia')->get(),
            // Riesgos críticos (nivel Alto) sin ningún tratamiento activo o implementado
            'altosSinTratamiento' => Riesgo::activos()->where('ponderacion', '>=', 6)
                ->whereDoesntHave('tratamientos', fn ($q) => $q->where('estado', '!=', 'Cancelado'))
                ->orderByDesc('ponderacion')->get(),
        ];

        return view('tratamientos.index', compact('tratamientos', 'alertas'));
    }

    public function create(Riesgo $riesgo)
    {
        if (! $riesgo->activo) {
            return redirect()->route('riesgos.show', $riesgo)->with('error', "No se pueden definir tratamientos para un riesgo en estado «{$riesgo->estado}».");
        }
        $tratamiento = new TratamientoRiesgo(['fecha_inicio' => today()]);

        return view('tratamientos.create', compact('riesgo', 'tratamiento'));
    }

    public function store(TratamientoRiesgoRequest $request, Riesgo $riesgo)
    {
        if (! $riesgo->activo) {
            return redirect()->route('riesgos.show', $riesgo)->with('error', "No se pueden definir tratamientos para un riesgo en estado «{$riesgo->estado}».");
        }
        $tratamiento = $riesgo->tratamientos()->create($request->validated() + [
            'estado' => 'Planificado',
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('tratamientos.show', $tratamiento)->with('success', 'Tratamiento registrado correctamente.');
    }

    public function show(TratamientoRiesgo $tratamiento)
    {
        $tratamiento->load('riesgo.unidad', 'avances.user', 'user');

        return view('tratamientos.show', compact('tratamiento'));
    }

    public function edit(TratamientoRiesgo $tratamiento)
    {
        $riesgo = $tratamiento->riesgo;

        return view('tratamientos.edit', compact('riesgo', 'tratamiento'));
    }

    public function update(TratamientoRiesgoRequest $request, TratamientoRiesgo $tratamiento)
    {
        $tratamiento->update($request->validated());

        return redirect()->route('tratamientos.show', $tratamiento)->with('success', 'Tratamiento actualizado correctamente.');
    }

    public function destroy(TratamientoRiesgo $tratamiento)
    {
        $riesgo = $tratamiento->riesgo;

        foreach ($tratamiento->avances as $avance) {
            if ($avance->evidencia_path) {
                Storage::disk('local')->delete($avance->evidencia_path);
            }
        }
        $tratamiento->delete();

        return redirect()->route('riesgos.show', $riesgo)->with('success', 'Tratamiento eliminado.');
    }

    /** Registra el resultado de la evaluación de eficacia (solo tratamientos implementados). */
    public function evaluarEficacia(Request $request, TratamientoRiesgo $tratamiento)
    {
        if ($tratamiento->estado !== 'Implementado') {
            return back()->with('error', 'Solo se puede evaluar la eficacia de un tratamiento implementado.');
        }

        $datos = $request->validate([
            'resultado_eficacia' => ['required', Rule::in(TratamientoRiesgo::RESULTADOS_EFICACIA)],
            'fecha_eficacia_real' => ['required', 'date', 'before_or_equal:today'],
            'conclusion_eficacia' => ['required', 'string'],
        ], [], [
            'resultado_eficacia' => 'resultado',
            'fecha_eficacia_real' => 'fecha de evaluación',
            'conclusion_eficacia' => 'conclusión',
        ]);

        $tratamiento->update($datos);

        return redirect()->route('tratamientos.show', $tratamiento)->with('success', 'Evaluación de eficacia registrada.');
    }
}
