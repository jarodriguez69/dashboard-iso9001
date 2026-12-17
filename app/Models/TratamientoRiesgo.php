<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TratamientoRiesgo extends Model
{
    protected $table = 'tratamientos_riesgo';

    protected $fillable = [
        'riesgo_id', 'estrategia', 'justificacion_seleccion', 'objetivo_resultado', 'acciones_controles',
        'responsable', 'autoridad_aprobacion', 'fecha_aprobacion', 'recursos', 'fecha_inicio', 'fecha_limite',
        'indicadores_seguimiento', 'riesgos_secundarios', 'fecha_evaluacion_eficacia', 'criterio_eficacia',
        'estado', 'porcentaje_avance', 'resultado_eficacia', 'fecha_eficacia_real', 'conclusion_eficacia', 'user_id',
    ];

    public const ESTRATEGIAS = [
        'evitar' => ['Evitar el riesgo', 'No iniciar o modificar la actividad que lo genera.'],
        'eliminar_fuente' => ['Eliminar la fuente', 'Eliminar la fuente del riesgo.'],
        'modificar_probabilidad' => ['Modificar la probabilidad', 'Medidas preventivas que reducen la probabilidad de ocurrencia.'],
        'modificar_consecuencias' => ['Modificar las consecuencias', 'Medidas de mitigación, contingencia o recuperación.'],
        'compartir' => ['Compartir / transferir', 'Compartir o transferir parte del riesgo, sin desplazar las responsabilidades institucionales.'],
        'aceptar' => ['Aceptar / retener', 'Decisión informada, documentada y adoptada por autoridad competente.'],
        'aprovechar' => ['Aprovechar la oportunidad', 'La incertidumbre puede contribuir favorablemente al logro de objetivos.'],
    ];

    public const ESTADOS = ['Planificado', 'En curso', 'Implementado', 'Cancelado'];
    public const ESTADOS_ACTIVOS = ['Planificado', 'En curso'];
    public const RESULTADOS_EFICACIA = ['Eficaz', 'No eficaz'];
    public const DIAS_ALERTA = 7;

    protected function casts(): array
    {
        return [
            'fecha_aprobacion' => 'date',
            'fecha_inicio' => 'date',
            'fecha_limite' => 'date',
            'fecha_evaluacion_eficacia' => 'date',
            'fecha_eficacia_real' => 'date',
            'porcentaje_avance' => 'integer',
        ];
    }

    public const CAMPOS_HISTORIAL = [
        'estrategia' => 'Alternativa',
        'objetivo_resultado' => 'Objetivo y resultado esperado',
        'acciones_controles' => 'Acciones y controles',
        'responsable' => 'Responsable',
        'autoridad_aprobacion' => 'Autoridad de aprobación',
        'fecha_limite' => 'Plazo',
        'fecha_evaluacion_eficacia' => 'Fecha prevista de eficacia',
        'criterio_eficacia' => 'Criterio de eficacia',
        'estado' => 'Estado',
        'porcentaje_avance' => '% de avance',
        'resultado_eficacia' => 'Resultado de eficacia',
    ];

    protected static function booted(): void
    {
        static::created(function (self $t) {
            HistorialRiesgo::registrar($t->riesgo_id, 'Tratamiento', "Se definió el tratamiento {$t->codigo}: {$t->estrategia_label} (responsable: {$t->responsable}, plazo: {$t->fecha_limite->format('d/m/Y')}).");
        });

        static::updated(function (self $t) {
            HistorialRiesgo::registrarCambios($t->riesgo_id, $t, self::CAMPOS_HISTORIAL, 'Tratamiento', "Tratamiento {$t->codigo}", [
                'estrategia' => fn ($v) => self::ESTRATEGIAS[$v][0] ?? $v,
                'fecha_limite' => fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') : null,
                'fecha_evaluacion_eficacia' => fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') : null,
            ]);
        });

        static::deleted(function (self $t) {
            HistorialRiesgo::registrar($t->riesgo_id, 'Tratamiento', "Se eliminó el tratamiento {$t->codigo} ({$t->estrategia_label}).");
        });
    }

    public function riesgo()
    {
        return $this->belongsTo(Riesgo::class);
    }

    public function avances()
    {
        return $this->hasMany(AvanceTratamiento::class)->orderByDesc('fecha')->orderByDesc('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // --- Alertas de vencimiento ---

    public function scopeActivos(Builder $q): Builder
    {
        return $q->whereIn('estado', self::ESTADOS_ACTIVOS);
    }

    public function scopeVencidos(Builder $q): Builder
    {
        return $q->activos()->whereDate('fecha_limite', '<', today());
    }

    public function scopeProximosAVencer(Builder $q): Builder
    {
        return $q->activos()->whereDate('fecha_limite', '>=', today())
            ->whereDate('fecha_limite', '<=', today()->addDays(self::DIAS_ALERTA));
    }

    public function scopeEficaciaPendienteVencida(Builder $q): Builder
    {
        return $q->where('estado', 'Implementado')->whereNull('resultado_eficacia')
            ->whereDate('fecha_evaluacion_eficacia', '<', today());
    }

    public function getEstrategiaLabelAttribute(): string
    {
        return self::ESTRATEGIAS[$this->estrategia][0] ?? $this->estrategia;
    }

    public function getVencidoAttribute(): bool
    {
        return in_array($this->estado, self::ESTADOS_ACTIVOS) && $this->fecha_limite->lt(today());
    }

    public function getColorEstadoAttribute(): string
    {
        if ($this->vencido) {
            return 'red';
        }

        return match ($this->estado) {
            'Implementado' => 'green',
            'En curso' => 'blue',
            'Cancelado' => 'secondary',
            default => 'azure',
        };
    }

    public function getCodigoAttribute(): string
    {
        return 'T-' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }
}
