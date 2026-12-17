<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AnalisisImpactoRiesgo extends Model
{
    protected $table = 'analisis_impacto_riesgo';

    protected $fillable = [
        'hallazgo_id', 'impacta', 'riesgo_id', 'accion', 'justificacion', 'fecha', 'fuente',
        'resultado', 'estado_gestion', 'user_id', 'atendido_por', 'atendido_at',
    ];

    public const ACCIONES = [
        'crear' => 'Crear un nuevo riesgo',
        'modificar' => 'Modificar el riesgo',
        'reevaluar' => 'Reevaluar el riesgo',
        'mantener' => 'Mantener el riesgo sin cambios',
    ];

    protected function casts(): array
    {
        return ['impacta' => 'boolean', 'fecha' => 'date', 'atendido_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $a) {
            if (! $a->impacta) {
                $a->riesgo_id = null;
                $a->accion = null;
            }
            $a->resultado = $a->calcularResultado();

            // Solo cambia el estado de gestión si cambió la decisión
            if (! $a->exists || $a->isDirty(['impacta', 'accion', 'riesgo_id'])) {
                $requiereAccion = $a->impacta && $a->accion !== 'mantener';
                $a->estado_gestion = $requiereAccion ? 'Pendiente' : 'No requiere acción';
                $a->atendido_por = null;
                $a->atendido_at = null;
            }
        });

        // Queda registrado en el historial del riesgo vinculado
        static::saved(function (self $a) {
            if ($a->riesgo_id && ($a->wasRecentlyCreated || $a->wasChanged(['impacta', 'accion', 'riesgo_id', 'justificacion']))) {
                HistorialRiesgo::registrar($a->riesgo_id, 'Análisis de impacto',
                    "Reporte diario #{$a->hallazgo_id}: {$a->resultado}. Justificación: {$a->justificacion}");
            }
        });
    }

    public function hallazgo()
    {
        return $this->belongsTo(Hallazgo::class);
    }

    public function riesgo()
    {
        return $this->belongsTo(Riesgo::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function atendidoPor()
    {
        return $this->belongsTo(User::class, 'atendido_por');
    }

    public function calcularResultado(): string
    {
        if (! $this->impacta) {
            return 'Sin impacto en riesgos';
        }
        $riesgo = $this->riesgo_id ? Riesgo::find($this->riesgo_id) : null;
        $sobre = $riesgo ? " ({$riesgo->codigo})" : '';

        return 'Impacta' . $sobre . ': ' . (self::ACCIONES[$this->accion] ?? $this->accion);
    }

    /** Marca el análisis como atendido por la gestión de riesgos (y vincula el riesgo creado, si corresponde). */
    public function atender(?Riesgo $riesgo = null): void
    {
        $this->forceFill([
            'estado_gestion' => 'Atendido',
            'atendido_por' => Auth::id(),
            'atendido_at' => now(),
        ]);
        if ($riesgo && ! $this->riesgo_id) {
            $this->riesgo_id = $riesgo->id;
            $this->resultado = $this->calcularResultado();
        }
        $this->saveQuietly();

        if ($this->riesgo_id) {
            HistorialRiesgo::registrar($this->riesgo_id, 'Análisis de impacto', "Se atendió el análisis del reporte diario #{$this->hallazgo_id}: {$this->resultado}.");
        }
    }
}
