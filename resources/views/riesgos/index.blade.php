@extends('layouts.admin')

@section('title', 'Gestión de Riesgos')
@section('page-title', 'Registro de Riesgos')

@section('content')
@php use App\Models\Riesgo; $escala = Riesgo::ESCALA; @endphp
<div class="row row-cards">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible" role="alert">
                <div class="d-flex">
                    <div><i class="ti ti-check fs-2 me-2"></i></div>
                    <div>{{ session('success') }}</div>
                </div>
                <a class="btn-close" data-bs-dismiss="alert" aria-label="close"></a>
            </div>
        @endif
    </div>

    {{-- Resumen por nivel --}}
    @foreach(['Alto' => 'red', 'Medio' => 'yellow', 'Bajo' => 'green'] as $nivel => $color)
        <div class="col-sm-4">
            <div class="card card-sm">
                <div class="card-body d-flex align-items-center">
                    <span class="bg-{{ $color }} text-{{ $color }}-fg avatar me-3"><i class="ti ti-alert-triangle"></i></span>
                    <div>
                        <div class="font-weight-medium">{{ $activos->filter(fn ($r) => $r->nivel === $nivel)->count() }} riesgos activos</div>
                        <div class="text-secondary">Nivel {{ $nivel }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    {{-- Análisis de impacto de reportes diarios pendientes de gestión --}}
    @if($analisisPendientes->isNotEmpty())
        <div class="col-12">
            <div class="card border-yellow">
                <div class="card-header"><h3 class="card-title"><i class="ti ti-bell-ringing me-2 text-yellow"></i>Análisis de impacto pendientes ({{ $analisisPendientes->count() }})</h3></div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>Reporte</th><th>Fecha</th><th>Unidad</th><th>Resultado del análisis</th><th>Justificación</th><th>Responsable</th><th></th></tr></thead>
                        <tbody>
                            @foreach($analisisPendientes as $a)
                                <tr>
                                    <td>#{{ $a->hallazgo_id }}</td>
                                    <td>{{ $a->fecha->format('d/m/Y') }}</td>
                                    <td>{{ $a->hallazgo->unidad->nombre ?? '—' }}</td>
                                    <td>{{ $a->resultado }}</td>
                                    <td class="text-wrap small" style="max-width: 280px">{{ \Illuminate\Support\Str::limit($a->justificacion, 120) }}</td>
                                    <td>{{ $a->user->name ?? '—' }}</td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            @if($a->accion === 'crear')
                                                <a href="{{ route('riesgos.create', ['analisis' => $a->id]) }}" class="btn btn-sm btn-primary">Crear riesgo</a>
                                            @elseif($a->accion === 'modificar' && $a->riesgo?->activo)
                                                <a href="{{ route('riesgos.edit', [$a->riesgo, 'analisis' => $a->id]) }}" class="btn btn-sm btn-primary">Modificar</a>
                                            @elseif($a->accion === 'reevaluar' && $a->riesgo?->activo)
                                                <a href="{{ route('reevaluaciones.create', [$a->riesgo, 'analisis' => $a->id]) }}" class="btn btn-sm btn-primary">Reevaluar</a>
                                            @endif
                                            <form action="{{ route('analisis.atender', $a) }}" method="POST" onsubmit="return confirm('¿Marcar este análisis como atendido?');">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary">Marcar atendido</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Matriz de calor severidad x probabilidad --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Matriz de riesgos (Severidad × Probabilidad)</h3></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered text-center mb-0" style="max-width: 560px; margin: 0 auto;">
                        <thead>
                            <tr>
                                <th class="text-secondary">Severidad ↓ / Probabilidad →</th>
                                @foreach($escala as $p => $def)<th>{{ $p }} – {{ $def['nivel'] }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(array_reverse($escala, true) as $s => $def)
                                <tr>
                                    <th>{{ $s }} – {{ $def['nivel'] }}</th>
                                    @foreach($escala as $p => $_)
                                        @php $color = Riesgo::colorPara($s * $p); $n = $matriz[$s][$p] ?? 0; @endphp
                                        <td class="bg-{{ $color }}-lt">
                                            <div class="small text-secondary">{{ $s * $p }}</div>
                                            <div class="h3 m-0">{{ $n ?: '·' }}</div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="text-secondary small text-center mt-2">Nivel: 1–2 Bajo · 3–4 Medio · 6–9 Alto. Cada celda muestra la ponderación y la cantidad de riesgos activos.</div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <h3 class="card-title mb-0">Listado de Riesgos</h3>
                    <div class="btn-group btn-group-sm">
                        @foreach(['Activo' => 'Activos', 'Baja' => 'Inactivos / dados de baja', 'Todos' => 'Histórico completo'] as $valor => $texto)
                            <a href="{{ route('riesgos.index', ['estado' => $valor]) }}" class="btn {{ $filtro === $valor ? 'btn-primary' : 'btn-outline-primary' }}">{{ $texto }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <div class="input-icon">
                        <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                        <input type="text" id="buscadorTabla" class="form-control" placeholder="Buscar en la tabla...">
                    </div>
                    <button id="btnExportar" class="btn btn-success"><i class="ti ti-file-spreadsheet me-2"></i> Exportar CSV</button>
                    <a href="{{ route('riesgos.create') }}" class="btn btn-primary"><i class="ti ti-plus me-2"></i> Nuevo Riesgo</a>
                </div>
            </div>
            <div class="table-responsive">
                <table id="miTabla" class="table card-table table-vcenter">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Fecha</th>
                            <th>Descripción del riesgo</th>
                            <th>Ámbito</th>
                            <th>Fuente</th>
                            <th>Responsable</th>
                            <th class="text-center">S</th>
                            <th class="text-center">P</th>
                            <th class="text-center">Ponderación</th>
                            <th>Estado</th>
                            <th>Tratamiento</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riesgos as $riesgo)
                            <tr>
                                <td><span class="text-secondary">R-{{ str_pad($riesgo->id, 3, '0', STR_PAD_LEFT) }}</span></td>
                                <td>{{ $riesgo->fecha_identificacion->format('d/m/Y') }}</td>
                                <td class="text-wrap" style="max-width: 320px;">{{ \Illuminate\Support\Str::limit($riesgo->descripcion, 120) }}</td>
                                <td class="text-secondary text-wrap" style="max-width: 200px;">
                                    {{ collect([$riesgo->unidad->nombre ?? null, $riesgo->proceso_proyecto])->filter()->join(' / ') }}
                                </td>
                                <td>{{ $riesgo->fuente_identificacion }}</td>
                                <td>{{ $riesgo->responsable }}</td>
                                <td class="text-center">{{ $riesgo->severidad }}</td>
                                <td class="text-center">{{ $riesgo->probabilidad }}</td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $riesgo->color_nivel }} text-{{ $riesgo->color_nivel }}-fg">{{ $riesgo->ponderacion }} – {{ $riesgo->nivel }}</span>
                                </td>
                                <td>
                                    @if($riesgo->activo)
                                        <span class="badge bg-green-lt">Activo</span>
                                    @else
                                        <span class="badge bg-secondary text-white" title="{{ $riesgo->motivo_baja }}">{{ $riesgo->estado }}</span>
                                        <div class="small text-secondary">{{ optional($riesgo->fecha_baja)->format('d/m/Y') }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($riesgo->tratamientos_vigentes_count)
                                        <span class="text-secondary">{{ $riesgo->tratamientos_vigentes_count }} vigente(s)</span>
                                    @elseif($riesgo->activo)
                                        <a href="{{ route('riesgos.tratamientos.create', $riesgo) }}" class="badge {{ $riesgo->nivel === 'Alto' ? 'bg-red text-red-fg' : 'bg-secondary-lt' }}">Sin tratamiento</a>
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('riesgos.show', $riesgo) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                                        @if($riesgo->activo)
                                            <a href="{{ route('riesgos.edit', $riesgo) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center py-4 text-secondary">
                                    <i class="ti ti-shield-check fs-1 d-block mb-2"></i>
                                    No hay riesgos para el filtro seleccionado.
                                </td>
                            </tr>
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
        document.querySelectorAll('#miTabla tbody tr').forEach(fila => {
            fila.style.display = fila.innerText.toLowerCase().includes(filtro) ? '' : 'none';
        });
    });

    document.getElementById('btnExportar').addEventListener('click', function () {
        const csv = [];
        document.querySelectorAll('#miTabla tr').forEach(fila => {
            if (fila.style.display === 'none') return;
            const columnas = fila.querySelectorAll('td, th');
            const valores = [];
            for (let j = 0; j < columnas.length - 1; j++) { // sin la columna "Acciones"
                valores.push('"' + columnas[j].innerText.replace(/"/g, '""').trim() + '"');
            }
            csv.push(valores.join(','));
        });
        const blob = new Blob(['﻿' + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'Registro_Riesgos.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
    });
</script>
@endsection
