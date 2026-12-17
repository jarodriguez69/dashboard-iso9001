<?php

namespace App\Http\Requests;

use App\Models\Riesgo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RiesgoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El acceso se controla con el middleware de rol en la ruta
    }

    public function rules(): array
    {
        $rules = [
            'fecha_identificacion' => ['required', 'date'],
            'objetivo_afectado' => ['required', 'string'],
            'descripcion' => ['required', 'string'],
            'fuente_causa' => ['required', 'string'],
            'evento_consecuencia' => ['required', 'string'],
            'unidad_id' => ['nullable', 'required_without:proceso_proyecto', 'exists:unidades,id'],
            'proceso_proyecto' => ['nullable', 'required_without:unidad_id', 'string', 'max:255'],
            'fuente_identificacion' => ['required', Rule::in(Riesgo::FUENTES_IDENTIFICACION)],
            'controles_existentes' => ['nullable', 'string'],
            'responsable' => ['required', 'string', 'max:255'],
            'informacion_evidencias' => ['nullable', 'string'],
            'severidad' => ['required', 'integer', 'between:1,3'],
            'probabilidad' => ['required', 'integer', 'between:1,3'],
            'riesgo_antecedente_id' => ['nullable', 'exists:riesgos,id', Rule::notIn([$this->route('riesgo')?->id])],
            'analisis_id' => ['nullable', 'exists:analisis_impacto_riesgo,id'],
        ];

        // Al editar, la ponderación no se modifica: solo cambia mediante una reevaluación documentada
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            unset($rules['severidad'], $rules['probabilidad']);
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'fecha_identificacion' => 'fecha de identificación',
            'objetivo_afectado' => 'objetivo afectado',
            'descripcion' => 'descripción del riesgo',
            'fuente_causa' => 'fuente y causa',
            'evento_consecuencia' => 'evento y consecuencia',
            'unidad_id' => 'unidad',
            'proceso_proyecto' => 'proceso / proyecto',
            'fuente_identificacion' => 'fuente de identificación',
            'controles_existentes' => 'controles existentes',
            'informacion_evidencias' => 'información y evidencias',
            'riesgo_antecedente_id' => 'riesgo antecedente',
        ];
    }

    public function messages(): array
    {
        return [
            'unidad_id.required_without' => 'Indicá la unidad o el proceso / proyecto asociado.',
            'proceso_proyecto.required_without' => 'Indicá la unidad o el proceso / proyecto asociado.',
        ];
    }
}
