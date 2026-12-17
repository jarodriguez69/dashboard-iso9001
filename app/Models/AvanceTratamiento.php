<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvanceTratamiento extends Model
{
    protected $table = 'avances_tratamiento';

    protected $fillable = [
        'tratamiento_riesgo_id', 'fecha', 'descripcion', 'porcentaje', 'evidencia_path', 'evidencia_nombre', 'user_id',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'porcentaje' => 'integer'];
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
