@php
    use App\Models\Riesgo;
    $escala = Riesgo::ESCALA;
@endphp

@if(!empty($analisis))
    <input type="hidden" name="analisis_id" value="{{ $analisis->id }}">
    <div class="alert alert-info">
        <i class="ti ti-link me-2"></i> Originado en el análisis de impacto del <strong>reporte diario #{{ $analisis->hallazgo_id }}</strong>:
        {{ $analisis->resultado }}. Al guardar, el análisis quedará marcado como atendido.
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <i class="ti ti-alert-circle me-2"></i> Revisá los campos marcados antes de guardar.
    </div>
@endif

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title"><i class="ti ti-id me-2"></i>Identificación</h3></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label required">Fecha de identificación</label>
                <input type="date" name="fecha_identificacion" class="form-control @error('fecha_identificacion') is-invalid @enderror"
                       value="{{ old('fecha_identificacion', optional($riesgo->fecha_identificacion)->format('Y-m-d')) }}" required>
                <small class="form-hint">Fecha de incorporación al registro.</small>
                @error('fecha_identificacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label required">Fuente de identificación</label>
                <select name="fuente_identificacion" class="form-select @error('fuente_identificacion') is-invalid @enderror" required>
                    <option value="">Seleccionar...</option>
                    @foreach(Riesgo::FUENTES_IDENTIFICACION as $fuente)
                        <option value="{{ $fuente }}" @selected(old('fuente_identificacion', $riesgo->fuente_identificacion) === $fuente)>{{ $fuente }}</option>
                    @endforeach
                </select>
                @error('fuente_identificacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label required">Responsable</label>
                <input type="text" name="responsable" class="form-control @error('responsable') is-invalid @enderror"
                       value="{{ old('responsable', $riesgo->responsable) }}" placeholder="Persona o área" required>
                <small class="form-hint">Del análisis, seguimiento y/o tratamiento.</small>
                @error('responsable')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Unidad</label>
                <select name="unidad_id" class="form-select @error('unidad_id') is-invalid @enderror">
                    <option value="">— Ninguna —</option>
                    @foreach($unidades as $unidad)
                        <option value="{{ $unidad->id }}" @selected((string) old('unidad_id', $riesgo->unidad_id) === (string) $unidad->id)>{{ $unidad->nombre }}</option>
                    @endforeach
                </select>
                @error('unidad_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Proceso / proyecto</label>
                <input type="text" name="proceso_proyecto" class="form-control @error('proceso_proyecto') is-invalid @enderror"
                       value="{{ old('proceso_proyecto', $riesgo->proceso_proyecto) }}" placeholder="Ej: Gestión de expedientes">
                <small class="form-hint">Ámbito asociado. Completá al menos la unidad o el proceso / proyecto.</small>
                @error('proceso_proyecto')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Riesgo antecedente</label>
                <select name="riesgo_antecedente_id" class="form-select @error('riesgo_antecedente_id') is-invalid @enderror">
                    <option value="">— Ninguno —</option>
                    @foreach($antecedentes ?? [] as $ant)
                        <option value="{{ $ant->id }}" @selected((string) old('riesgo_antecedente_id', $riesgo->riesgo_antecedente_id) === (string) $ant->id)>
                            {{ $ant->codigo }} · {{ \Illuminate\Support\Str::limit($ant->descripcion, 70) }}{{ $ant->estado !== 'Activo' ? ' (' . $ant->estado . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <small class="form-hint">Opcional. Vincula este registro con los antecedentes de otro riesgo.</small>
                @error('riesgo_antecedente_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h3 class="card-title"><i class="ti ti-target me-2"></i>Descripción del riesgo</h3></div>
    <div class="card-body">
        @foreach([
            'objetivo_afectado' => ['Objetivo afectado', 'Objetivo estratégico, operativo, de proceso, proyecto o servicio que podría verse afectado.', true],
            'descripcion' => ['Descripción del riesgo', 'Situación incierta expresada en relación con el objetivo que podría afectar.', true],
            'fuente_causa' => ['Fuente y causa', 'Origen, circunstancia o factor que podría generar el riesgo.', true],
            'evento_consecuencia' => ['Evento y consecuencia', 'Qué podría ocurrir y cuáles serían sus efectos sobre los objetivos.', true],
            'controles_existentes' => ['Controles existentes', 'Medidas vigentes que previenen, detectan o mitigan el riesgo.', false],
            'informacion_evidencias' => ['Información y evidencias', 'Datos, antecedentes, supuestos y limitaciones utilizados.', false],
        ] as $campo => [$label, $ayuda, $requerido])
            <div class="mb-3">
                <label class="form-label {{ $requerido ? 'required' : '' }}">{{ $label }}</label>
                <textarea name="{{ $campo }}" rows="3" class="form-control @error($campo) is-invalid @enderror"
                          placeholder="{{ $ayuda }}" @if($requerido) required @endif>{{ old($campo, $riesgo->$campo) }}</textarea>
                @error($campo)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </div>
</div>

@if($riesgo->exists)
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title"><i class="ti ti-scale me-2"></i>Ponderación del riesgo</h3></div>
    <div class="card-body d-flex align-items-center flex-wrap gap-3">
        <div>Severidad <strong>{{ $riesgo->severidad }}</strong> × Probabilidad <strong>{{ $riesgo->probabilidad }}</strong> =</div>
        <span class="h1 m-0">{{ $riesgo->ponderacion }}</span>
        <span class="badge bg-{{ $riesgo->color_nivel }} text-{{ $riesgo->color_nivel }}-fg fs-4">Riesgo {{ $riesgo->nivel }}</span>
        <div class="text-secondary small w-100">
            <i class="ti ti-lock me-1"></i> La ponderación no se edita directamente. Para modificarla registrá una
            <a href="{{ route('reevaluaciones.create', $riesgo) }}">reevaluación</a> sustentada en evidencias.
        </div>
    </div>
</div>

@else
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title"><i class="ti ti-scale me-2"></i>Ponderación del riesgo</h3></div>
    <div class="card-body">
        <div class="row">
            @foreach(['severidad' => 'Severidad / impacto', 'probabilidad' => 'Probabilidad'] as $campo => $label)
                <div class="col-md-6 mb-3">
                    <label class="form-label required">{{ $label }}</label>
                    <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column">
                        @foreach($escala as $valor => $def)
                            <label class="form-selectgroup-item flex-fill">
                                <input type="radio" name="{{ $campo }}" value="{{ $valor }}" class="form-selectgroup-input js-ponderacion"
                                       @checked((int) old($campo, $riesgo->$campo) === $valor) required>
                                <div class="form-selectgroup-label d-flex align-items-center p-3 text-start">
                                    <div class="me-3"><span class="form-selectgroup-check"></span></div>
                                    <div>
                                        <strong>{{ $valor }} – {{ $def['nivel'] }}</strong>
                                        <div class="text-secondary small">{{ $def[$campo] }}</div>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error($campo)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>

        <div class="d-flex align-items-center gap-3 p-3 bg-light rounded">
            <div class="text-secondary">Ponderación = Severidad × Probabilidad</div>
            <div class="h1 m-0" id="ponderacionValor">–</div>
            <span class="badge fs-4" id="ponderacionNivel"></span>
        </div>
    </div>
</div>

@endif

@if(!$riesgo->exists)
@push('riesgo-scripts')
<script>
    (function () {
        const valor = document.getElementById('ponderacionValor');
        const nivel = document.getElementById('ponderacionNivel');

        function recalcular() {
            const s = document.querySelector('input[name="severidad"]:checked');
            const p = document.querySelector('input[name="probabilidad"]:checked');
            if (!s || !p) { valor.textContent = '–'; nivel.textContent = ''; nivel.className = 'badge fs-4'; return; }
            const total = s.value * p.value;
            const [texto, color] = total >= 6 ? ['Alto', 'red'] : total >= 3 ? ['Medio', 'yellow'] : ['Bajo', 'green'];
            valor.textContent = total;
            nivel.textContent = 'Riesgo ' + texto;
            nivel.className = 'badge fs-4 bg-' + color + ' text-' + color + '-fg';
        }

        document.querySelectorAll('.js-ponderacion').forEach(el => el.addEventListener('change', recalcular));
        recalcular();
    })();
</script>
@endpush
@endif
