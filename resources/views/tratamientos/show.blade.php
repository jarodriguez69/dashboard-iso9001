@extends('layouts.admin')

@section('title', 'Tratamiento ' . $tratamiento->codigo)
@section('page-title', 'Tratamiento ' . $tratamiento->codigo . ' · ' . $tratamiento->estrategia_label)

@section('content')
@php $riesgo = $tratamiento->riesgo; @endphp
<div class="row row-cards">
    <div class="col-12">
        @foreach(['success' => 'success', 'error' => 'danger'] as $key => $tipo)
            @if(session($key))
                <div class="alert alert-{{ $tipo }} alert-dismissible">{{ session($key) }}<a class="btn-close" data-bs-dismiss="alert"></a></div>
            @endif
        @endforeach
        @if($tratamiento->vencido)
            <div class="alert alert-danger"><i class="ti ti-alarm me-2"></i> Tratamiento <strong>vencido</strong>: el plazo era el {{ $tratamiento->fecha_limite->format('d/m/Y') }}.</div>
        @elseif($tratamiento->estado === 'Implementado' && !$tratamiento->resultado_eficacia && $tratamiento->fecha_evaluacion_eficacia->lt(today()))
            <div class="alert alert-warning"><i class="ti ti-clock-exclamation me-2"></i> La evaluación de eficacia estaba prevista para el {{ $tratamiento->fecha_evaluacion_eficacia->format('d/m/Y') }} y aún no se registró.</div>
        @endif

        @include('tratamientos._riesgo_resumen')
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">Plan de tratamiento</h3>
                <div class="d-flex gap-2">
                    <a href="{{ route('tratamientos.edit', $tratamiento) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-edit me-1"></i>Editar</a>
                    <form action="{{ route('tratamientos.destroy', $tratamiento) }}" method="POST" onsubmit="return confirm('¿Eliminar este tratamiento y todos sus avances y evidencias?');">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="badge bg-{{ $tratamiento->color_estado }} text-{{ $tratamiento->color_estado }}-fg">{{ $tratamiento->vencido ? 'Vencido' : $tratamiento->estado }}</span>
                    <div class="progress flex-fill" style="height: 10px">
                        <div class="progress-bar" style="width: {{ $tratamiento->porcentaje_avance }}%"></div>
                    </div>
                    <strong>{{ $tratamiento->porcentaje_avance }}%</strong>
                </div>
                <dl class="row mb-0">
                    <dt class="col-md-4">Alternativa</dt><dd class="col-md-8">{{ $tratamiento->estrategia_label }}</dd>
                    <dt class="col-md-4">Justificación</dt><dd class="col-md-8" style="white-space: pre-line">{{ $tratamiento->justificacion_seleccion }}</dd>
                    <dt class="col-md-4">Objetivo y resultado esperado</dt><dd class="col-md-8" style="white-space: pre-line">{{ $tratamiento->objetivo_resultado }}</dd>
                    <dt class="col-md-4">Acciones y controles</dt><dd class="col-md-8" style="white-space: pre-line">{{ $tratamiento->acciones_controles }}</dd>
                    <dt class="col-md-4">Responsable</dt><dd class="col-md-8">{{ $tratamiento->responsable }}</dd>
                    <dt class="col-md-4">Autoridad de aprobación</dt><dd class="col-md-8">{{ $tratamiento->autoridad_aprobacion ?? '—' }}{{ $tratamiento->fecha_aprobacion ? ' · ' . $tratamiento->fecha_aprobacion->format('d/m/Y') : '' }}</dd>
                    <dt class="col-md-4">Recursos</dt><dd class="col-md-8" style="white-space: pre-line">{{ $tratamiento->recursos ?? '—' }}</dd>
                    <dt class="col-md-4">Plazo</dt><dd class="col-md-8">{{ optional($tratamiento->fecha_inicio)->format('d/m/Y') ?? '—' }} → <strong>{{ $tratamiento->fecha_limite->format('d/m/Y') }}</strong></dd>
                    <dt class="col-md-4">Indicadores y seguimiento</dt><dd class="col-md-8" style="white-space: pre-line">{{ $tratamiento->indicadores_seguimiento }}</dd>
                    <dt class="col-md-4">Riesgos secundarios</dt><dd class="col-md-8" style="white-space: pre-line">{{ $tratamiento->riesgos_secundarios ?? '—' }}</dd>
                    <dt class="col-md-4">Evaluación de eficacia prevista</dt><dd class="col-md-8">{{ $tratamiento->fecha_evaluacion_eficacia->format('d/m/Y') }}</dd>
                    <dt class="col-md-4">Criterio de eficacia</dt><dd class="col-md-8" style="white-space: pre-line">{{ $tratamiento->criterio_eficacia }}</dd>
                </dl>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-chart-arrows me-2"></i>Evaluación de eficacia</h3></div>
            <div class="card-body">
                @if($tratamiento->resultado_eficacia)
                    <span class="badge bg-{{ $tratamiento->resultado_eficacia === 'Eficaz' ? 'green' : 'red' }} text-white fs-5">{{ $tratamiento->resultado_eficacia }}</span>
                    <span class="text-secondary ms-2">evaluado el {{ $tratamiento->fecha_eficacia_real->format('d/m/Y') }}</span>
                    <p class="mt-2 mb-3" style="white-space: pre-line">{{ $tratamiento->conclusion_eficacia }}</p>
                    @if($tratamiento->resultado_eficacia === 'Eficaz')
                        <a href="{{ route('reevaluaciones.create', $riesgo) }}" class="btn btn-outline-primary btn-sm"><i class="ti ti-refresh me-1"></i> Reevaluar el riesgo</a>
                    @endif
                @endif

                @if($tratamiento->estado === 'Implementado')
                    <form action="{{ route('tratamientos.eficacia', $tratamiento) }}" method="POST" class="{{ $tratamiento->resultado_eficacia ? 'mt-3 pt-3 border-top' : '' }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Resultado</label>
                                <select name="resultado_eficacia" class="form-select @error('resultado_eficacia') is-invalid @enderror" required>
                                    <option value="">Seleccionar...</option>
                                    @foreach(App\Models\TratamientoRiesgo::RESULTADOS_EFICACIA as $r)
                                        <option value="{{ $r }}" @selected(old('resultado_eficacia', $tratamiento->resultado_eficacia) === $r)>{{ $r }}</option>
                                    @endforeach
                                </select>
                                @error('resultado_eficacia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Fecha de evaluación</label>
                                <input type="date" name="fecha_eficacia_real" max="{{ today()->format('Y-m-d') }}" class="form-control @error('fecha_eficacia_real') is-invalid @enderror" value="{{ old('fecha_eficacia_real', optional($tratamiento->fecha_eficacia_real)->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required>
                                @error('fecha_eficacia_real')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Conclusión</label>
                            <textarea name="conclusion_eficacia" rows="3" class="form-control @error('conclusion_eficacia') is-invalid @enderror" required placeholder="Resultado frente al criterio: {{ $tratamiento->criterio_eficacia }}">{{ old('conclusion_eficacia', $tratamiento->conclusion_eficacia) }}</textarea>
                            @error('conclusion_eficacia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary"><i class="ti ti-check me-1"></i> {{ $tratamiento->resultado_eficacia ? 'Actualizar evaluación' : 'Registrar evaluación' }}</button>
                    </form>
                @elseif(!$tratamiento->resultado_eficacia)
                    <p class="text-secondary mb-0">La eficacia se evalúa una vez que el tratamiento está implementado (avance al 100%).</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if($tratamiento->estado !== 'Cancelado')
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title"><i class="ti ti-progress me-2"></i>Registrar avance</h3></div>
                <div class="card-body">
                    <form action="{{ route('avances.store', $tratamiento) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label required">Fecha</label>
                                <input type="date" name="fecha" max="{{ today()->format('Y-m-d') }}" class="form-control @error('fecha') is-invalid @enderror" value="{{ old('fecha', today()->format('Y-m-d')) }}" required>
                                @error('fecha')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label required">% de avance</label>
                                <input type="number" name="porcentaje" min="0" max="100" class="form-control @error('porcentaje') is-invalid @enderror" value="{{ old('porcentaje', $tratamiento->porcentaje_avance) }}" required>
                                @error('porcentaje')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required">Descripción del avance</label>
                            <textarea name="descripcion" rows="3" class="form-control @error('descripcion') is-invalid @enderror" required>{{ old('descripcion') }}</textarea>
                            @error('descripcion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Evidencia</label>
                            <input type="file" name="evidencia" class="form-control @error('evidencia') is-invalid @enderror">
                            <small class="form-hint">PDF, Office, imágenes, CSV o ZIP. Máx. 10 MB.</small>
                            @error('evidencia')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary w-100"><i class="ti ti-plus me-1"></i> Registrar avance</button>
                        <small class="form-hint mt-2"><i class="ti ti-info-circle"></i> Registrar avances no modifica la ponderación del riesgo.</small>
                    </form>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header"><h3 class="card-title">Historial de avances</h3></div>
            <div class="list-group list-group-flush">
                @forelse($tratamiento->avances as $avance)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $avance->fecha->format('d/m/Y') }} · {{ $avance->porcentaje }}%</strong>
                            <form action="{{ route('avances.destroy', $avance) }}" method="POST" onsubmit="return confirm('¿Eliminar este avance y su evidencia?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-ghost-danger p-1" title="Eliminar"><i class="ti ti-trash"></i></button>
                            </form>
                        </div>
                        <div style="white-space: pre-line">{{ $avance->descripcion }}</div>
                        @if($avance->evidencia_path)
                            <a href="{{ route('avances.evidencia', $avance) }}" class="small"><i class="ti ti-paperclip"></i> {{ $avance->evidencia_nombre }}</a>
                        @endif
                        <div class="text-secondary small">{{ $avance->user->name ?? '—' }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Aún no hay avances registrados.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
