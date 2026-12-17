@php use App\Models\TratamientoRiesgo; $estrategiaActual = old('estrategia', $tratamiento->estrategia); @endphp

@if($errors->any())
    <div class="alert alert-danger"><i class="ti ti-alert-circle me-2"></i> Revisá los campos marcados antes de guardar.</div>
@endif

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title"><i class="ti ti-route me-2"></i>Alternativa de tratamiento</h3></div>
    <div class="card-body">
        <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column mb-3">
            @foreach(TratamientoRiesgo::ESTRATEGIAS as $clave => [$label, $ayuda])
                <label class="form-selectgroup-item flex-fill">
                    <input type="radio" name="estrategia" value="{{ $clave }}" class="form-selectgroup-input js-estrategia" @checked($estrategiaActual === $clave) required>
                    <div class="form-selectgroup-label d-flex align-items-center p-2 text-start">
                        <div class="me-3"><span class="form-selectgroup-check"></span></div>
                        <div><strong>{{ $label }}</strong> <span class="text-secondary small">· {{ $ayuda }}</span></div>
                    </div>
                </label>
            @endforeach
        </div>
        @error('estrategia')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

        <div class="mb-3">
            <label class="form-label required">Justificación de la selección</label>
            <textarea name="justificacion_seleccion" rows="3" class="form-control @error('justificacion_seleccion') is-invalid @enderror" required
                placeholder="Beneficios esperados, costos, recursos, obligaciones y posibles efectos sobre otros objetivos.">{{ old('justificacion_seleccion', $tratamiento->justificacion_seleccion) }}</textarea>
            @error('justificacion_seleccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        @if($tratamiento->exists)
            <div class="mb-3" style="max-width: 300px">
                <label class="form-label required">Estado</label>
                <select name="estado" class="form-select @error('estado') is-invalid @enderror">
                    @foreach(TratamientoRiesgo::ESTADOS as $estado)
                        <option value="{{ $estado }}" @selected(old('estado', $tratamiento->estado) === $estado)>{{ $estado }}</option>
                    @endforeach
                </select>
                @error('estado')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endif
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title"><i class="ti ti-list-check me-2"></i>Plan de acción</h3></div>
    <div class="card-body">
        @foreach([
            'objetivo_resultado' => ['Objetivo y resultado esperado', 'Qué se busca lograr con el tratamiento.', true],
            'acciones_controles' => ['Acciones y controles a implementar o modificar', 'Detalle de las acciones, controles nuevos o modificados.', true],
            'recursos' => ['Recursos', 'Humanos, materiales, tecnológicos, presupuestarios.', false],
            'indicadores_seguimiento' => ['Indicadores, evidencias y mecanismos de seguimiento', 'Cómo se medirá y con qué evidencias se seguirá el avance.', true],
            'riesgos_secundarios' => ['Riesgos secundarios', 'Nuevos riesgos que podría generar el tratamiento.', false],
        ] as $campo => [$label, $ayuda, $req])
            <div class="mb-3">
                <label class="form-label {{ $req ? 'required' : '' }}">{{ $label }}</label>
                <textarea name="{{ $campo }}" rows="3" class="form-control @error($campo) is-invalid @enderror" placeholder="{{ $ayuda }}" @if($req) required @endif>{{ old($campo, $tratamiento->$campo) }}</textarea>
                @error($campo)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title"><i class="ti ti-user-check me-2"></i>Responsables y plazos</h3></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label required">Responsable</label>
                <input type="text" name="responsable" class="form-control @error('responsable') is-invalid @enderror" value="{{ old('responsable', $tratamiento->responsable) }}" required>
                @error('responsable')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label" id="lblAutoridad">Autoridad de aprobación</label>
                <input type="text" name="autoridad_aprobacion" class="form-control @error('autoridad_aprobacion') is-invalid @enderror" value="{{ old('autoridad_aprobacion', $tratamiento->autoridad_aprobacion) }}" placeholder="Cuando corresponda">
                @error('autoridad_aprobacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label" id="lblFechaAprob">Fecha de aprobación</label>
                <input type="date" name="fecha_aprobacion" class="form-control @error('fecha_aprobacion') is-invalid @enderror" value="{{ old('fecha_aprobacion', optional($tratamiento->fecha_aprobacion)->format('Y-m-d')) }}">
                @error('fecha_aprobacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="alert alert-warning d-none" id="avisoAceptar">
            <i class="ti ti-gavel me-1"></i> Aceptar o retener el riesgo requiere una decisión informada, documentada y adoptada por autoridad competente.
        </div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Fecha de inicio</label>
                <input type="date" name="fecha_inicio" class="form-control @error('fecha_inicio') is-invalid @enderror" value="{{ old('fecha_inicio', optional($tratamiento->fecha_inicio)->format('Y-m-d')) }}">
                @error('fecha_inicio')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label required">Plazo de implementación</label>
                <input type="date" name="fecha_limite" class="form-control @error('fecha_limite') is-invalid @enderror" value="{{ old('fecha_limite', optional($tratamiento->fecha_limite)->format('Y-m-d')) }}" required>
                @error('fecha_limite')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title"><i class="ti ti-chart-arrows me-2"></i>Evaluación de eficacia</h3></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label required">Fecha prevista de evaluación</label>
                <input type="date" name="fecha_evaluacion_eficacia" class="form-control @error('fecha_evaluacion_eficacia') is-invalid @enderror" value="{{ old('fecha_evaluacion_eficacia', optional($tratamiento->fecha_evaluacion_eficacia)->format('Y-m-d')) }}" required>
                @error('fecha_evaluacion_eficacia')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-8 mb-3">
                <label class="form-label required">Criterio para evaluar la eficacia</label>
                <textarea name="criterio_eficacia" rows="2" class="form-control @error('criterio_eficacia') is-invalid @enderror" required placeholder="Ej: cero vencimientos de plazos durante 3 meses consecutivos.">{{ old('criterio_eficacia', $tratamiento->criterio_eficacia) }}</textarea>
                @error('criterio_eficacia')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>

@push('tratamiento-scripts')
<script>
    (function () {
        const aviso = document.getElementById('avisoAceptar');
        const lbls = [document.getElementById('lblAutoridad'), document.getElementById('lblFechaAprob')];
        function actualizar() {
            const sel = document.querySelector('input[name="estrategia"]:checked');
            const aceptar = sel && sel.value === 'aceptar';
            aviso.classList.toggle('d-none', !aceptar);
            lbls.forEach(l => l.classList.toggle('required', aceptar));
        }
        document.querySelectorAll('.js-estrategia').forEach(el => el.addEventListener('change', actualizar));
        actualizar();
    })();
</script>
@endpush
