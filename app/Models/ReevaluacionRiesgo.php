<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReevaluacionRiesgo extends Model
{
    protected $table = 'reevaluaciones_riesgo';

    protected $fillable = [
        'riesgo_id', 'tratamiento_riesgo_id', 'fecha',
        'severidad_anterior', 'probabilidad_anterior', 'ponderacion_anterior',
        'severidad_nueva', 'probabilidad_nueva', 'ponderacion_nueva',
        'fundamento', 'evidencia_path', 'evidencia_nombre', 'user_id',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    protected static function booted(): void
    {
        static::created(function (self $r) {
            $detalle = "Reevaluación: {$r->severidad_anterior}×{$r->probabilidad_anterior}={$r->ponderacion_anterior} → {$r->severidad_nueva}×{$r->probabilidad_nueva}={$r->ponderacion_nueva}. Fundamento: {$r->fundamento}";
            if ($r->tratamiento_riesgo_id) {
                $detalle .= ' (sustentada en ' . TratamientoRiesgo::find($r->tratamiento_riesgo_id)?->codigo . ')';
            }
            HistorialRiesgo::registrar($r->riesgo_id, 'Reevaluación', $detalle);
        });
    }

    public function riesgo()
    {
        return $this->belongsTo(Riesgo::class);
    }

    public function tratamiento()
    {
        return $this->belongsTo(TratamientoRiesgo::class, 'tratamiento_riesgo_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
