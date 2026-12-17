@extends('layouts.admin')

@section('title', 'Reevaluar Riesgo')
@section('page-title', 'Reevaluar Riesgo ' . $riesgo->codigo)

@section('content')
@php $escala = App\Models\Riesgo::ESCALA; @endphp
<div class="row row-cards">
    <div class="col-lg-10 offset-lg-1">
        @include('tratamientos._riesgo_resumen')

        <div class="alert alert-info">
            <i class="ti ti-info-circle me-2"></i>
            La implementación de acciones no reduce automáticamente la ponderación. La reevaluación debe sustentarse en evidencias de
            funcionamiento y eficacia de los controles o medidas aplicadas. <strong>Para reducir la ponderación es obligatorio vincular un tratamiento evaluado como "Eficaz".</strong>
        </div>

        <form action="{{ route('reevaluaciones.store', $riesgo) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if($analisisId)
                <input type="hidden" name="analisis_id" value="{{ $analisisId }}">
                <div class="alert alert-secondary"><i class="ti ti-link me-1"></i> Esta reevaluación responde a un análisis de impacto de un reporte diario; al registrarla quedará atendido.</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Nueva evaluación</h3></div>
                <div class="card-body">
                    <div class="mb-3" style="max-width: 250px">
                        <label class="form-label required">Fecha de reevaluación</label>
                        <input type="date" name="fecha" max="{{ today()->format('Y-m-d') }}" class="form-control" value="{{ old('fecha', today()->format('Y-m-d')) }}" required>
                    </div>
                    <div class="row">
                        @foreach(['severidad' => 'Severidad / impacto', 'probabilidad' => 'Probabilidad'] as $campo => $label)
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">{{ $label }} <span class="text-secondary">(actual: {{ $riesgo->$campo }})</span></label>
                                <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column">
                                    @foreach($escala as $valor => $def)
                                        <label class="form-selectgroup-item flex-fill">
                                            <input type="radio" name="{{ $campo }}" value="{{ $valor }}" class="form-selectgroup-input js-ponderacion" @checked((int) old($campo, $riesgo->$campo) === $valor) required>
                                            <div class="form-selectgroup-label d-flex align-items-center p-2 text-start">
                                                <div class="me-3"><span class="form-selectgroup-check"></span></div>
                                                <div><strong>{{ $valor }} – {{ $def['nivel'] }}</strong><div class="text-secondary small">{{ $def[$campo] }}</div></div>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded">
                        <div>Actual: <strong>{{ $riesgo->ponderacion }}</strong> → Nueva:</div>
                        <div class="h1 m-0" id="ponderacionValor">–</div>
                        <span class="badge fs-4" id="ponderacionNivel"></span>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Sustento</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" id="lblTratamiento">Tratamiento con eficacia comprobada</label>
                        <select name="tratamiento_riesgo_id" class="form-select">
                            <option value="">— Ninguno —</option>
                            @foreach($tratamientosEficaces as $t)
                                <option value="{{ $t->id }}" @selected((string) old('tratamiento_riesgo_id') === (string) $t->id)>
                                    {{ $t->codigo }} · {{ $t->estrategia_label }} (eficaz el {{ $t->fecha_eficacia_real->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                        @if($tratamientosEficaces->isEmpty())
                            <small class="form-hint text-warning">Este riesgo no tiene tratamientos evaluados como eficaces: solo podrá mantener o aumentar la ponderación.</small>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Fundamento y evidencias de eficacia</label>
                        <textarea name="fundamento" rows="4" class="form-control" required minlength="20"
                            placeholder="Datos que demuestran el funcionamiento y la eficacia de los controles o medidas aplicadas.">{{ old('fundamento') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Archivo de evidencia</label>
                        <input type="file" name="evidencia" class="form-control">
                        <small class="form-hint">Máx. 10 MB.</small>
                    </div>
                </div>
            </div>

            <div class="text-end mb-4">
                <a href="{{ route('riesgos.show', $riesgo) }}" class="btn btn-link link-secondary me-2">Cancelar</a>
                <button class="btn btn-primary"><i class="ti ti-refresh me-2"></i> Registrar Reevaluación</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const actual = {{ $riesgo->ponderacion }};
        const valor = document.getElementById('ponderacionValor');
        const nivel = document.getElementById('ponderacionNivel');
        const lbl = document.getElementById('lblTratamiento');
        function recalcular() {
            const s = document.querySelector('input[name="severidad"]:checked');
            const p = document.querySelector('input[name="probabilidad"]:checked');
            if (!s || !p) return;
            const total = s.value * p.value;
            const [texto, color] = total >= 6 ? ['Alto', 'red'] : total >= 3 ? ['Medio', 'yellow'] : ['Bajo', 'green'];
            valor.textContent = total;
            nivel.textContent = 'Riesgo ' + texto;
            nivel.className = 'badge fs-4 bg-' + color + ' text-' + color + '-fg';
            lbl.classList.toggle('required', total < actual);
        }
        document.querySelectorAll('.js-ponderacion').forEach(el => el.addEventListener('change', recalcular));
        recalcular();
    })();
</script>
@endsection
