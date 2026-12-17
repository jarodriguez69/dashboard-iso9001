<div class="card mb-3">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="text-secondary small">Riesgo a tratar</div>
            <a href="{{ route('riesgos.show', $riesgo) }}" class="fw-bold">{{ $riesgo->codigo }}</a>
            <span class="ms-1">{{ \Illuminate\Support\Str::limit($riesgo->descripcion, 140) }}</span>
        </div>
        <span class="badge bg-{{ $riesgo->color_nivel }} text-{{ $riesgo->color_nivel }}-fg fs-5">Ponderación {{ $riesgo->ponderacion }} – {{ $riesgo->nivel }}</span>
    </div>
</div>
