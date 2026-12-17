<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class HistorialRiesgo extends Model
{
    protected $table = 'historial_riesgos';

    public const UPDATED_AT = null;

    protected $fillable = ['riesgo_id', 'user_id', 'tipo', 'campo', 'valor_anterior', 'valor_nuevo', 'detalle'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function riesgo()
    {
        return $this->belongsTo(Riesgo::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function registrar(int $riesgoId, string $tipo, ?string $detalle = null, ?string $campo = null, $anterior = null, $nuevo = null): self
    {
        return self::create([
            'riesgo_id' => $riesgoId,
            'user_id' => Auth::id(),
            'tipo' => $tipo,
            'campo' => $campo,
            'valor_anterior' => $anterior === null ? null : (string) $anterior,
            'valor_nuevo' => $nuevo === null ? null : (string) $nuevo,
            'detalle' => $detalle,
        ]);
    }

    /** Registra un cambio por cada campo modificado del modelo, usando etiquetas legibles. */
    public static function registrarCambios(int $riesgoId, Model $modelo, array $etiquetas, string $tipo, ?string $prefijo = null, array $formateadores = []): void
    {
        foreach ($modelo->getChanges() as $campo => $nuevo) {
            if (! array_key_exists($campo, $etiquetas)) {
                continue;
            }
            $anterior = $modelo->getOriginal($campo);
            $fmt = $formateadores[$campo] ?? fn ($v) => $v instanceof \DateTimeInterface ? $v->format('d/m/Y') : $v;

            self::registrar($riesgoId, $tipo, $prefijo, $etiquetas[$campo], $fmt($anterior), $fmt($modelo->getAttribute($campo)));
        }
    }
}
