@extends('layouts.admin')

@section('title', 'Plan de Tratamiento')
@section('page-title', 'Plan de Tratamiento de Riesgos')

@section('content')
<div class="row row-cards">
    {{-- Alertas --}}
    @php
        $bloques = [
            ['vencidos', 'red', 'ti-alarm', 'Tratamientos vencidos', fn ($t) => 'venció el ' . $t->fecha_limite->format('d/m/Y')],
            ['proximos', 'yellow', 'ti-clock', 'Vencen en los próximos ' . App\Models\TratamientoRiesgo::DIAS_ALERTA . ' días', fn ($t) => 'vence el ' . $t->fecha_limite->format('d/m/Y')],
            ['eficacia', 'orange', 'ti-chart-arrows', 'Evaluación de eficacia pendiente', fn ($t) => 'prevista el ' . $t->fecha_evaluacion_eficacia->format('d/m/Y')],
        ];
    @endphp
    @foreach($bloques as [$clave, $color, $icono, $titulo, $detalle])
        <div class="col-md-6 col-xl-3">
            <div class="card card-sm h-100 {{ $alertas[$clave]->isNotEmpty() ? 'border-' . $color : '' }}">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <span class="bg-{{ $color }} text-{{ $color }}-fg avatar avatar-sm me-2"><i class="ti {{ $icono }}"></i></span>
                        <div><strong>{{ $alertas[$clave]->count() }}</strong> · {{ $titulo }}</div>
                    </div>
                    @foreach($alertas[$clave]->take(5) as $t)
                        <div class="small"><a href="{{ route('tratamientos.show', $t) }}">{{ $t->codigo }}</a> ({{ $t->riesgo->codigo }}) · {{ $detalle($t) }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
    <div class="col-md-6 col-xl-3">
        <div class="card card-sm h-100 {{ $alertas['altosSinTratamiento']->isNotEmpty() ? 'border-red' : '' }}">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                    <span class="bg-red text-red-fg avatar avatar-sm me-2"><i class="ti ti-flame"></i></span>
                    <div><strong>{{ $alertas['altosSinTratamiento']->count() }}</strong> · Riesgos altos sin tratamiento</div>
                </div>
                @foreach($alertas['altosSinTratamiento']->take(5) as $r)
                    <div class="small"><a href="{{ route('riesgos.tratamientos.create', $r) }}">{{ $r->codigo }}</a> · ponderación {{ $r->ponderacion }}</div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="card-title">Tratamientos (priorizados por nivel de riesgo)</h3>
                <div class="input-icon">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input type="text" id="buscadorTabla" class="form-control" placeholder="Buscar en la tabla...">
                </div>
            </div>
            <div class="table-responsive">
                <table id="miTabla" class="table card-table table-vcenter">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Riesgo</th>
                            <th>Alternativa</th>
                            <th>Responsable</th>
                            <th>Plazo</th>
                            <th>Avance</th>
                            <th>Estado</th>
                            <th>Eficacia</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tratamientos as $t)
                            <tr>
                                <td>{{ $t->codigo }}</td>
                                <td>
                                    <span class="badge bg-{{ $t->riesgo->color_nivel }} text-{{ $t->riesgo->color_nivel }}-fg me-1">{{ $t->riesgo->ponderacion }}</span>
                                    <a href="{{ route('riesgos.show', $t->riesgo) }}">{{ $t->riesgo->codigo }}</a>
                                    <div class="text-secondary small text-wrap" style="max-width: 280px">{{ \Illuminate\Support\Str::limit($t->riesgo->descripcion, 80) }}</div>
                                </td>
                                <td>{{ $t->estrategia_label }}</td>
                                <td>{{ $t->responsable }}</td>
                                <td class="{{ $t->vencido ? 'text-danger fw-bold' : '' }}">{{ $t->fecha_limite->format('d/m/Y') }}</td>
                                <td style="min-width: 110px">
                                    <div class="progress progress-sm"><div class="progress-bar" style="width: {{ $t->porcentaje_avance }}%"></div></div>
                                    <small>{{ $t->porcentaje_avance }}%</small>
                                </td>
                                <td><span class="badge bg-{{ $t->color_estado }} text-{{ $t->color_estado }}-fg">{{ $t->vencido ? 'Vencido' : $t->estado }}</span></td>
                                <td>{{ $t->resultado_eficacia ?? '—' }}</td>
                                <td><a href="{{ route('tratamientos.show', $t) }}" class="btn btn-sm btn-outline-secondary">Ver</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center py-4 text-secondary">Aún no hay tratamientos. Se crean desde la ficha de cada riesgo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.getElementById('buscadorTabla').addEventListener('keyup', function () {
        const filtro = this.value.toLowerCase();
        document.querySelectorAll('#miTabla tbody tr').forEach(f => f.style.display = f.innerText.toLowerCase().includes(filtro) ? '' : 'none');
    });
</script>
@endsection
