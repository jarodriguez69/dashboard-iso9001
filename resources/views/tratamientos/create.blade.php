@extends('layouts.admin')

@section('title', 'Nuevo Tratamiento')
@section('page-title', 'Nuevo Tratamiento para ' . $riesgo->codigo)

@section('content')
<div class="row row-cards">
    <div class="col-lg-10 offset-lg-1">
        @include('tratamientos._riesgo_resumen')
        <form action="{{ route('riesgos.tratamientos.store', $riesgo) }}" method="POST">
            @csrf
            @include('tratamientos._form')
            <div class="text-end mb-4">
                <a href="{{ route('riesgos.show', $riesgo) }}" class="btn btn-link link-secondary me-2">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-2"></i> Guardar Tratamiento</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
    @stack('tratamiento-scripts')
@endsection
