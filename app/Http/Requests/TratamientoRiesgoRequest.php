<?php

namespace App\Http\Requests;

use App\Models\TratamientoRiesgo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TratamientoRiesgoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Acceso controlado por middleware rol:Admin
    }

    public function rules(): array
    {
        $rules = [
            'estrategia' => ['required', Rule::in(array_keys(TratamientoRiesgo::ESTRATEGIAS))],
            'justificacion_seleccion' => ['required', 'string'],
            'objetivo_resultado' => ['required', 'string'],
            'acciones_controles' => ['required', 'string'],
            'responsable' => ['required', 'string', 'max:255'],
            // Aceptar el riesgo exige decisión adoptada por autoridad competente
            'autoridad_aprobacion' => ['nullable', 'required_if:estrategia,aceptar', 'string', 'max:255'],
            'fecha_aprobacion' => ['nullable', 'required_if:estrategia,aceptar', 'date'],
            'recursos' => ['nullable', 'string'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_limite' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'indicadores_seguimiento' => ['required', 'string'],
            'riesgos_secundarios' => ['nullable', 'string'],
            'fecha_evaluacion_eficacia' => ['required', 'date', 'after_or_equal:fecha_limite'],
            'criterio_eficacia' => ['required', 'string'],
        ];

        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $rules['estado'] = ['required', Rule::in(TratamientoRiesgo::ESTADOS)];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'justificacion_seleccion' => 'justificación de la selección',
            'objetivo_resultado' => 'objetivo y resultado esperado',
            'acciones_controles' => 'acciones y controles',
            'autoridad_aprobacion' => 'autoridad de aprobación',
            'fecha_aprobacion' => 'fecha de aprobación',
            'fecha_inicio' => 'fecha de inicio',
            'fecha_limite' => 'plazo de implementación',
            'indicadores_seguimiento' => 'indicadores y seguimiento',
            'riesgos_secundarios' => 'riesgos secundarios',
            'fecha_evaluacion_eficacia' => 'fecha prevista de evaluación de eficacia',
            'criterio_eficacia' => 'criterio de eficacia',
        ];
    }

    public function messages(): array
    {
        return [
            'autoridad_aprobacion.required_if' => 'Para aceptar o retener el riesgo se debe indicar la autoridad competente que adopta la decisión.',
            'fecha_aprobacion.required_if' => 'Para aceptar o retener el riesgo se debe indicar la fecha de la decisión.',
        ];
    }
}
