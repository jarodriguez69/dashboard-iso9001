@extends('layouts.admin')

@section('title', 'Editar Tratamiento')
@section('page-title', 'Editar Tratamiento ' . $tratamiento->codigo)

@section('content')
<div class="row row-cards">
    <div class="col-lg-10 offset-lg-1">
        @include('tratamientos._riesgo_resumen')
        <form action="{{ route('tratamientos.update', $tratamiento) }}" method="POST">
            @csrf
            @method('PUT')
            @include('tratamientos._form')
            <div class="text-end mb-4">
                <a href="{{ route('tratamientos.show', $tratamiento) }}" class="btn btn-link link-secondary me-2">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-2"></i> Actualizar Tratamiento</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
    @stack('tratamiento-scripts')
@endsection
