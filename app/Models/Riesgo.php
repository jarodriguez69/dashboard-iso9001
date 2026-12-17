<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Riesgo extends Model
{
    protected $table = 'riesgos';

    protected $fillable = [
        'fecha_identificacion',
        'objetivo_afectado',
        'descripcion',
        'fuente_causa',
        'evento_consecuencia',
        'unidad_id',
        'proceso_proyecto',
        'fuente_identificacion',
        'controles_existentes',
        'responsable',
        'informacion_evidencias',
        'severidad',
        'probabilidad',
        'user_id',
        'riesgo_antecedente_id',
    ];

    public const ESTADOS = ['Activo', 'Inactivo', 'Dado de baja'];
    public const ESTADOS_BAJA = ['Inactivo', 'Dado de baja'];

    /** Campos cuyo cambio queda registrado en el historial cronológico. */
    public const CAMPOS_HISTORIAL = [
        'fecha_identificacion' => 'Fecha de identificación',
        'objetivo_afectado' => 'Objetivo afectado',
        'descripcion' => 'Descripción',
        'fuente_causa' => 'Fuente y causa',
        'evento_consecuencia' => 'Evento y consecuencia',
        'unidad_id' => 'Unidad',
        'proceso_proyecto' => 'Proceso / proyecto',
        'fuente_identificacion' => 'Fuente de identificación',
        'controles_existentes' => 'Controles existentes',
        'responsable' => 'Responsable',
        'informacion_evidencias' => 'Información y evidencias',
        'severidad' => 'Severidad',
        'probabilidad' => 'Probabilidad',
        'ponderacion' => 'Ponderación',
        'estado' => 'Estado',
    ];

    public const FUENTES_IDENTIFICACION = [
        'Planificación', 'Auditoría', 'Evento', 'Indicador', 'Revisión', 'Cambio', 'Otra',
    ];

    // Escala 1-3 para severidad/impacto y probabilidad
    public const ESCALA = [
        1 => [
            'nivel' => 'Baja',
            'severidad' => 'Impacto menor, sin afectación significativa de los resultados u objetivos.',
            'probabilidad' => 'Poco probable que ocurra, según antecedentes y condiciones conocidas.',
        ],
        2 => [
            'nivel' => 'Media',
            'severidad' => 'Impacto moderado, con afectación parcial de resultados o del funcionamiento del proceso.',
            'probabilidad' => 'Existe una posibilidad razonable de ocurrencia.',
        ],
        3 => [
            'nivel' => 'Alta',
            'severidad' => 'Impacto significativo, con posibilidad de comprometer objetivos, resultados, continuidad del proceso o del SGC.',
            'probabilidad' => 'Elevada posibilidad de ocurrencia, conforme a antecedentes y condiciones conocidas.',
        ],
    ];

    protected function casts(): array
    {
        return [
            'fecha_identificacion' => 'date',
            'severidad' => 'integer',
            'probabilidad' => 'integer',
            'ponderacion' => 'integer',
            'fecha_baja' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // La ponderación siempre se calcula en el servidor: severidad x probabilidad
        static::saving(function (Riesgo $riesgo) {
            $riesgo->ponderacion = (int) $riesgo->severidad * (int) $riesgo->probabilidad;
        });

        static::created(function (Riesgo $riesgo) {
            $detalle = "Alta del riesgo con ponderación {$riesgo->ponderacion} ({$riesgo->nivel}).";
            if ($riesgo->riesgo_antecedente_id) {
                $detalle .= ' Vinculado al antecedente ' . self::find($riesgo->riesgo_antecedente_id)?->codigo . '.';
            }
            HistorialRiesgo::registrar($riesgo->id, 'Alta', $detalle);
        });

        static::updated(function (Riesgo $riesgo) {
            HistorialRiesgo::registrarCambios($riesgo->id, $riesgo, self::CAMPOS_HISTORIAL, 'Modificación', null, [
                'unidad_id' => fn ($id) => $id ? Unidad::find($id)?->nombre : null,
                'fecha_identificacion' => fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') : null,
            ]);

            // La clasificación (nivel) deriva de la ponderación
            if ($riesgo->wasChanged('ponderacion')) {
                $anterior = self::nivelPara((int) $riesgo->getOriginal('ponderacion'));
                if ($anterior !== $riesgo->nivel) {
                    HistorialRiesgo::registrar($riesgo->id, 'Modificación', null, 'Clasificación (nivel)', $anterior, $riesgo->nivel);
                }
            }
        });
    }

    public function unidad()
    {
        return $this->belongsTo(Unidad::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tratamientos()
    {
        return $this->hasMany(TratamientoRiesgo::class);
    }

    public function historial()
    {
        return $this->hasMany(HistorialRiesgo::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function analisisImpacto()
    {
        return $this->hasMany(AnalisisImpactoRiesgo::class)->orderByDesc('fecha');
    }

    public function antecedente()
    {
        return $this->belongsTo(Riesgo::class, 'riesgo_antecedente_id');
    }

    public function derivados()
    {
        return $this->hasMany(Riesgo::class, 'riesgo_antecedente_id');
    }

    public function usuarioBaja()
    {
        return $this->belongsTo(User::class, 'baja_user_id');
    }

    public function scopeActivos($q)
    {
        return $q->where('estado', 'Activo');
    }

    public function getActivoAttribute(): bool
    {
        return $this->estado === 'Activo';
    }

    public function reevaluaciones()
    {
        return $this->hasMany(ReevaluacionRiesgo::class)->orderByDesc('fecha')->orderByDesc('id');
    }

    public function getCodigoAttribute(): string
    {
        return 'R-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }

    /** Nivel de riesgo según la ponderación (matriz 3x3: 1-2 Bajo, 3-4 Medio, 6-9 Alto). */
    public static function nivelPara(int $ponderacion): string
    {
        return match (true) {
            $ponderacion >= 6 => 'Alto',
            $ponderacion >= 3 => 'Medio',
            default => 'Bajo',
        };
    }

    public static function colorPara(int $ponderacion): string
    {
        return match (self::nivelPara($ponderacion)) {
            'Alto' => 'red',
            'Medio' => 'yellow',
            default => 'green',
        };
    }

    public function getNivelAttribute(): string
    {
        return self::nivelPara((int) $this->ponderacion);
    }

    public function getColorNivelAttribute(): string
    {
        return self::colorPara((int) $this->ponderacion);
    }
}
