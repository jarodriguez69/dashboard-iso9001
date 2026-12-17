@extends('layouts.admin')

@section('title', 'Nuevo Riesgo')
@section('page-title', 'Registrar Nuevo Riesgo')

@section('content')
<div class="row row-cards">
    <div class="col-lg-10 offset-lg-1">
        <form action="{{ route('riesgos.store') }}" method="POST">
            @csrf
            @include('riesgos._form')
            <div class="text-end mb-4">
                <a href="{{ route('riesgos.index') }}" class="btn btn-link link-secondary me-2">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-2"></i> Guardar Riesgo</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
    @stack('riesgo-scripts')
@endsection
