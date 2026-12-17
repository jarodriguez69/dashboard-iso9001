@extends('layouts.admin')

@section('title', 'Detalle de Riesgo')
@section('page-title', 'Riesgo R-' . str_pad($riesgo->id, 3, '0', STR_PAD_LEFT))

@section('content')
@php $escala = App\Models\Riesgo::ESCALA; @endphp
<div class="row row-cards">
    <div class="col-lg-10 offset-lg-1">
        @foreach(['success' => 'success', 'error' => 'danger'] as $key => $tipo)
            @if(session($key))
                <div class="alert alert-{{ $tipo }} alert-dismissible">{{ session($key) }}<a class="btn-close" data-bs-dismiss="alert"></a></div>
            @endif
        @endforeach
        @if($errors->any())
            <div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        @endif

        @unless($riesgo->activo)
            <div class="alert alert-secondary">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div>
                        <i class="ti ti-archive me-1"></i> Riesgo en estado <strong>«{{ $riesgo->estado }}»</strong> desde el {{ optional($riesgo->fecha_baja)->format('d/m/Y') }}
                        por {{ $riesgo->usuarioBaja->name ?? '—' }}.
                        <div><strong>Motivo:</strong> {{ $riesgo->motivo_baja }}</div>
                        @if($riesgo->aprobacion_baja)<div><strong>Aprobación:</strong> {{ $riesgo->aprobacion_baja }}</div>@endif
                    </div>
                    <div class="d-flex gap-2 align-items-start">
                        <button class="btn btn-sm btn-success" data-bs-toggle="collapse" data-bs-target="#formReactivar"><i class="ti ti-player-play me-1"></i> Reactivar</button>
                        <a href="{{ route('riesgos.create', ['antecedente' => $riesgo->id]) }}" class="btn btn-sm btn-outline-primary"><i class="ti ti-git-branch me-1"></i> Nuevo registro vinculado</a>
                    </div>
                </div>
                <form action="{{ route('riesgos.reactivar', $riesgo) }}" method="POST" class="collapse mt-3" id="formReactivar">
                    @csrf
                    <label class="form-label required">Fundamento de la reactivación</label>
                    <textarea name="motivo_reactivacion" rows="2" class="form-control mb-2" required minlength="10" placeholder="Por qué el riesgo vuelve a ser pertinente.">{{ old('motivo_reactivacion') }}</textarea>
                    <button class="btn btn-success btn-sm">Confirmar reactivación</button>
                </form>
            </div>
        @endunless
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <div class="text-secondary small">Ponderación (Severidad {{ $riesgo->severidad }} × Probabilidad {{ $riesgo->probabilidad }})</div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="h1 m-0">{{ $riesgo->ponderacion }}</span>
                            <span class="badge bg-{{ $riesgo->color_nivel }} text-{{ $riesgo->color_nivel }}-fg fs-4">Riesgo {{ $riesgo->nivel }}</span>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        @if($riesgo->activo)
                            <a href="{{ route('riesgos.tratamientos.create', $riesgo) }}" class="btn btn-primary"><i class="ti ti-plus me-1"></i> Nuevo tratamiento</a>
                            <a href="{{ route('reevaluaciones.create', $riesgo) }}" class="btn btn-outline-primary"><i class="ti ti-refresh me-1"></i> Reevaluar</a>
                            <a href="{{ route('riesgos.edit', $riesgo) }}" class="btn btn-outline-secondary"><i class="ti ti-edit me-1"></i> Editar</a>
                            <button class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#formBaja"><i class="ti ti-archive me-1"></i> Dar de baja</button>
                        @endif
                        <a href="{{ route('riesgos.index') }}" class="btn btn-link">Volver</a>
                    </div>
                </div>
            </div>
        </div>

        @if($riesgo->activo)
            <div class="card mb-3 collapse {{ $errors->hasAny(['motivo_baja', 'fecha_baja', 'estado']) ? 'show' : '' }}" id="formBaja">
                <div class="card-header"><h3 class="card-title text-danger"><i class="ti ti-archive me-2"></i>Dar de baja el riesgo</h3></div>
                <form action="{{ route('riesgos.baja', $riesgo) }}" method="POST" class="card-body">
                    @csrf
                    <p class="text-secondary">La baja no elimina el registro ni su historial: el riesgo se conserva como antecedente y puede reactivarse. Los tratamientos en curso se cancelarán.</p>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label required">Nuevo estado</label>
                            <select name="estado" class="form-select">
                                @foreach(App\Models\Riesgo::ESTADOS_BAJA as $e)
                                    <option value="{{ $e }}" @selected(old('estado') === $e)>{{ $e }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label required">Fecha</label>
                            <input type="date" name="fecha_baja" max="{{ today()->format('Y-m-d') }}" class="form-control" value="{{ old('fecha_baja', today()->format('Y-m-d')) }}" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Aprobado por</label>
                            <input type="text" name="aprobacion_baja" class="form-control" value="{{ old('aprobacion_baja') }}" placeholder="Cuando corresponda">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Motivo</label>
                        <textarea name="motivo_baja" rows="2" class="form-control" required minlength="10">{{ old('motivo_baja') }}</textarea>
                    </div>
                    <button class="btn btn-danger" onclick="return confirm('¿Confirmás la baja del riesgo?');">Confirmar baja</button>
                </form>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-md-3">Fecha de identificación</dt><dd class="col-md-9">{{ $riesgo->fecha_identificacion->format('d/m/Y') }}</dd>
                    <dt class="col-md-3">Fuente de identificación</dt><dd class="col-md-9">{{ $riesgo->fuente_identificacion }}</dd>
                    <dt class="col-md-3">Unidad</dt><dd class="col-md-9">{{ $riesgo->unidad->nombre ?? '—' }}</dd>
                    <dt class="col-md-3">Proceso / proyecto</dt><dd class="col-md-9">{{ $riesgo->proceso_proyecto ?? '—' }}</dd>
                    <dt class="col-md-3">Responsable</dt><dd class="col-md-9">{{ $riesgo->responsable }}</dd>
                    <dt class="col-md-3">Objetivo afectado</dt><dd class="col-md-9" style="white-space: pre-line">{{ $riesgo->objetivo_afectado }}</dd>
                    <dt class="col-md-3">Descripción del riesgo</dt><dd class="col-md-9" style="white-space: pre-line">{{ $riesgo->descripcion }}</dd>
                    <dt class="col-md-3">Fuente y causa</dt><dd class="col-md-9" style="white-space: pre-line">{{ $riesgo->fuente_causa }}</dd>
                    <dt class="col-md-3">Evento y consecuencia</dt><dd class="col-md-9" style="white-space: pre-line">{{ $riesgo->evento_consecuencia }}</dd>
                    <dt class="col-md-3">Controles existentes</dt><dd class="col-md-9" style="white-space: pre-line">{{ $riesgo->controles_existentes ?? '—' }}</dd>
                    <dt class="col-md-3">Información y evidencias</dt><dd class="col-md-9" style="white-space: pre-line">{{ $riesgo->informacion_evidencias ?? '—' }}</dd>
                    <dt class="col-md-3">Severidad / impacto</dt><dd class="col-md-9">{{ $riesgo->severidad }} – {{ $escala[$riesgo->severidad]['nivel'] }} <span class="text-secondary">· {{ $escala[$riesgo->severidad]['severidad'] }}</span></dd>
                    <dt class="col-md-3">Probabilidad</dt><dd class="col-md-9">{{ $riesgo->probabilidad }} – {{ $escala[$riesgo->probabilidad]['nivel'] }} <span class="text-secondary">· {{ $escala[$riesgo->probabilidad]['probabilidad'] }}</span></dd>
                    <dt class="col-md-3">Estado</dt><dd class="col-md-9">{{ $riesgo->estado }}</dd>
                    @if($riesgo->antecedente)
                        <dt class="col-md-3">Antecedente</dt><dd class="col-md-9"><a href="{{ route('riesgos.show', $riesgo->antecedente) }}">{{ $riesgo->antecedente->codigo }}</a> ({{ $riesgo->antecedente->estado }})</dd>
                    @endif
                    @if($riesgo->derivados->isNotEmpty())
                        <dt class="col-md-3">Registros vinculados</dt>
                        <dd class="col-md-9">@foreach($riesgo->derivados as $d)<a href="{{ route('riesgos.show', $d) }}" class="me-2">{{ $d->codigo }}</a>@endforeach</dd>
                    @endif
                    <dt class="col-md-3">Registrado por</dt><dd class="col-md-9">{{ $riesgo->user->name ?? '—' }} · {{ $riesgo->created_at->format('d/m/Y H:i') }}</dd>
                </dl>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-route me-2"></i>Tratamientos</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Código</th><th>Alternativa</th><th>Responsable</th><th>Plazo</th><th>Avance</th><th>Estado</th><th>Eficacia</th><th></th></tr></thead>
                    <tbody>
                        @forelse($riesgo->tratamientos as $t)
                            <tr>
                                <td>{{ $t->codigo }}</td>
                                <td>{{ $t->estrategia_label }}</td>
                                <td>{{ $t->responsable }}</td>
                                <td class="{{ $t->vencido ? 'text-danger fw-bold' : '' }}">{{ $t->fecha_limite->format('d/m/Y') }}</td>
                                <td>{{ $t->porcentaje_avance }}%</td>
                                <td><span class="badge bg-{{ $t->color_estado }} text-{{ $t->color_estado }}-fg">{{ $t->vencido ? 'Vencido' : $t->estado }}</span></td>
                                <td>{{ $t->resultado_eficacia ?? '—' }}</td>
                                <td><a href="{{ route('tratamientos.show', $t) }}" class="btn btn-sm btn-outline-secondary">Ver</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-secondary py-3">Sin tratamientos definidos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-history me-2"></i>Historial de reevaluaciones</h3></div>
            <div class="list-group list-group-flush">
                @forelse($riesgo->reevaluaciones as $re)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between flex-wrap">
                            <strong>{{ $re->fecha->format('d/m/Y') }}</strong>
                            <span>
                                {{ $re->severidad_anterior }}×{{ $re->probabilidad_anterior }} = <strong>{{ $re->ponderacion_anterior }}</strong>
                                <i class="ti ti-arrow-right"></i>
                                {{ $re->severidad_nueva }}×{{ $re->probabilidad_nueva }} = <strong>{{ $re->ponderacion_nueva }}</strong>
                            </span>
                        </div>
                        <div style="white-space: pre-line">{{ $re->fundamento }}</div>
                        <div class="small text-secondary">
                            @if($re->tratamiento) Sustentada en <a href="{{ route('tratamientos.show', $re->tratamiento) }}">{{ $re->tratamiento->codigo }}</a> · @endif
                            @if($re->evidencia_path)<a href="{{ route('reevaluaciones.evidencia', $re) }}"><i class="ti ti-paperclip"></i> {{ $re->evidencia_nombre }}</a> · @endif
                            {{ $re->user->name ?? '—' }}
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">Sin reevaluaciones. La ponderación vigente es la de la evaluación inicial.</div>
                @endforelse
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-clipboard-list me-2"></i>Reportes diarios vinculados</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Reporte</th><th>Fecha</th><th>Resultado del análisis</th><th>Justificación</th><th>Responsable</th><th>Gestión</th></tr></thead>
                    <tbody>
                        @forelse($riesgo->analisisImpacto as $a)
                            <tr>
                                <td><a href="{{ route('reportes.edit', $a->hallazgo_id) }}">#{{ $a->hallazgo_id }}</a></td>
                                <td>{{ $a->fecha->format('d/m/Y') }}</td>
                                <td>{{ $a->resultado }}</td>
                                <td class="text-wrap small" style="max-width: 300px">{{ $a->justificacion }}</td>
                                <td>{{ $a->user->name ?? '—' }}</td>
                                <td><span class="badge {{ $a->estado_gestion === 'Pendiente' ? 'bg-yellow text-yellow-fg' : 'bg-secondary-lt' }}">{{ $a->estado_gestion }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-3">Ningún reporte diario se vinculó a este riesgo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-timeline me-2"></i>Historial cronológico</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter table-sm">
                    <thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Tipo</th><th>Campo</th><th>Anterior</th><th>Nuevo</th><th>Detalle</th></tr></thead>
                    <tbody>
                        @foreach($riesgo->historial as $h)
                            <tr>
                                <td class="text-nowrap">{{ $h->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $h->user->name ?? 'Sistema' }}</td>
                                <td><span class="badge bg-azure-lt">{{ $h->tipo }}</span></td>
                                <td>{{ $h->campo ?? '' }}</td>
                                <td class="text-wrap small text-secondary" style="max-width: 220px">{{ \Illuminate\Support\Str::limit($h->valor_anterior, 150) }}</td>
                                <td class="text-wrap small" style="max-width: 220px">{{ \Illuminate\Support\Str::limit($h->valor_nuevo, 150) }}</td>
                                <td class="text-wrap small" style="max-width: 320px">{{ $h->detalle }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
