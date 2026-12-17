{{-- El análisis de impacto en riesgos solo lo completa un Admin --}}
@if(Auth::user()->rol === 'Admin')
@php
    $analisis = $analisis ?? null;
    $impacta = old('impacta_riesgo', $analisis ? (int) $analisis->impacta : null);
    $accion = old('accion_riesgo', $analisis->accion ?? null);
    $riesgoSel = old('riesgo_id', $analisis->riesgo_id ?? null);
@endphp

<div class="card mt-3" id="cardAnalisisRiesgo">
    <div class="card-header">
        <h3 class="card-title"><i class="ti ti-shield-exclamation me-2"></i>Análisis de impacto en riesgos</h3>
        @if($analisis)
            <div class="card-actions">
                <span class="badge {{ $analisis->estado_gestion === 'Pendiente' ? 'bg-yellow text-yellow-fg' : 'bg-secondary-lt' }}">{{ $analisis->estado_gestion }}</span>
            </div>
        @endif
    </div>
    <div class="card-body">
        @if($errors->hasAny(['impacta_riesgo', 'accion_riesgo', 'riesgo_id', 'justificacion_impacto', 'fecha_analisis']))
            <div class="alert alert-danger">
                @foreach(['impacta_riesgo', 'accion_riesgo', 'riesgo_id', 'justificacion_impacto', 'fecha_analisis'] as $c)
                    @error($c)<div>{{ $message }}</div>@enderror
                @endforeach
            </div>
        @endif

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label required">¿El desvío impacta en un riesgo?</label>
                <div class="form-selectgroup">
                    <label class="form-selectgroup-item">
                        <input type="radio" name="impacta_riesgo" value="1" class="form-selectgroup-input js-impacta" @checked($impacta === 1 || $impacta === '1') required>
                        <span class="form-selectgroup-label"><i class="ti ti-check me-1"></i>Sí</span>
                    </label>
                    <label class="form-selectgroup-item">
                        <input type="radio" name="impacta_riesgo" value="0" class="form-selectgroup-input js-impacta" @checked($impacta === 0 || $impacta === '0') required>
                        <span class="form-selectgroup-label"><i class="ti ti-x me-1"></i>No</span>
                    </label>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label required">Fecha del análisis</label>
                <input type="date" name="fecha_analisis" max="{{ today()->format('Y-m-d') }}" class="form-control"
                       value="{{ old('fecha_analisis', optional($analisis?->fecha)->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required>
            </div>
        </div>

        <div id="bloqueImpacto" class="d-none">
            <div class="mb-3">
                <label class="form-label required">¿Qué corresponde hacer con el riesgo?</label>
                <div class="form-selectgroup form-selectgroup-boxes d-flex flex-wrap">
                    @foreach(\App\Models\AnalisisImpactoRiesgo::ACCIONES as $clave => $label)
                        <label class="form-selectgroup-item flex-fill">
                            <input type="radio" name="accion_riesgo" value="{{ $clave }}" class="form-selectgroup-input js-accion" @checked($accion === $clave)>
                            <span class="form-selectgroup-label">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" id="lblRiesgo">Riesgo afectado</label>
                <select name="riesgo_id" class="form-select">
                    <option value="">— Seleccionar riesgo —</option>
                    @foreach($riesgos as $r)
                        <option value="{{ $r->id }}" @selected((string) $riesgoSel === (string) $r->id)>
                            {{ $r->codigo }} · {{ \Illuminate\Support\Str::limit($r->descripcion, 90) }} (ponderación {{ $r->ponderacion }}){{ $r->estado !== 'Activo' ? ' — ' . $r->estado : '' }}
                        </option>
                    @endforeach
                </select>
                <small class="form-hint" id="hintRiesgo">Si corresponde crear un riesgo nuevo, podés indicar opcionalmente un riesgo relacionado.</small>
            </div>
        </div>

        <div class="mb-0">
            <label class="form-label required" id="lblJustificacion">Evaluación y justificación</label>
            <textarea name="justificacion_impacto" rows="3" class="form-control" required minlength="10"
                placeholder="Explicá por qué el desvío impacta (o no) en los riesgos identificados.">{{ old('justificacion_impacto', $analisis->justificacion ?? '') }}</textarea>
        </div>

        @if($analisis)
            <div class="text-secondary small mt-2">
                Resultado: <strong>{{ $analisis->resultado }}</strong> · Fuente: {{ $analisis->fuente }} ·
                Responsable: {{ $analisis->user->name ?? '—' }} · {{ $analisis->fecha->format('d/m/Y') }}
                @if($analisis->atendido_at) · Atendido el {{ $analisis->atendido_at->format('d/m/Y') }} por {{ $analisis->atendidoPor->name ?? '—' }} @endif
            </div>
        @endif
    </div>
</div>

<script>
    (function () {
        const bloque = document.getElementById('bloqueImpacto');
        const lblRiesgo = document.getElementById('lblRiesgo');
        const hint = document.getElementById('hintRiesgo');
        function actualizar() {
            const imp = document.querySelector('input[name="impacta_riesgo"]:checked');
            const acc = document.querySelector('input[name="accion_riesgo"]:checked');
            const si = imp && imp.value === '1';
            bloque.classList.toggle('d-none', !si);
            document.querySelectorAll('.js-accion').forEach(el => el.required = si);
            const crear = acc && acc.value === 'crear';
            lblRiesgo.textContent = crear ? 'Riesgo relacionado (opcional)' : 'Riesgo afectado';
            lblRiesgo.classList.toggle('required', si && !crear);
            hint.classList.toggle('d-none', !crear);
        }
        document.querySelectorAll('.js-impacta, .js-accion').forEach(el => el.addEventListener('change', actualizar));
        actualizar();
    })();
</script>
@endif
