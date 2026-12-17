<?php

namespace App\Http\Controllers;

use App\Models\AvanceTratamiento;
use App\Models\TratamientoRiesgo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AvanceTratamientoController extends Controller
{
    public const MIMES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,jpg,jpeg,png,txt,csv,zip';

    public function store(Request $request, TratamientoRiesgo $tratamiento)
    {
        if ($tratamiento->estado === 'Cancelado') {
            return back()->with('error', 'No se pueden registrar avances en un tratamiento cancelado.');
        }

        $datos = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'descripcion' => ['required', 'string'],
            'porcentaje' => ['required', 'integer', 'between:0,100'],
            'evidencia' => ['nullable', 'file', 'max:10240', 'mimes:' . self::MIMES],
        ], [], ['porcentaje' => 'porcentaje de avance', 'evidencia' => 'archivo de evidencia']);

        if ($request->hasFile('evidencia')) {
            $archivo = $request->file('evidencia');
            $datos['evidencia_path'] = $archivo->store("evidencias/tratamientos/{$tratamiento->id}", 'local');
            $datos['evidencia_nombre'] = $archivo->getClientOriginalName();
        }
        unset($datos['evidencia']);

        $tratamiento->avances()->create($datos + ['user_id' => Auth::id()]);

        // El avance actualiza el estado del plan, pero NO modifica la ponderación del riesgo
        $tratamiento->porcentaje_avance = $datos['porcentaje'];
        $tratamiento->estado = $datos['porcentaje'] >= 100 ? 'Implementado' : ($datos['porcentaje'] > 0 ? 'En curso' : $tratamiento->estado);
        $tratamiento->save();

        return redirect()->route('tratamientos.show', $tratamiento)->with('success', 'Avance registrado.');
    }

    public function destroy(AvanceTratamiento $avance)
    {
        $tratamiento = $avance->tratamiento;

        if ($avance->evidencia_path) {
            Storage::disk('local')->delete($avance->evidencia_path);
        }
        $avance->delete();

        $tratamiento->update(['porcentaje_avance' => $tratamiento->avances()->value('porcentaje') ?? 0]);

        return redirect()->route('tratamientos.show', $tratamiento)->with('success', 'Avance eliminado.');
    }

    public function evidencia(AvanceTratamiento $avance)
    {
        abort_unless($avance->evidencia_path && Storage::disk('local')->exists($avance->evidencia_path), 404);

        return Storage::disk('local')->download($avance->evidencia_path, $avance->evidencia_nombre);
    }
}
