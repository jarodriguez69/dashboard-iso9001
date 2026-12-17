@extends('layouts.admin')

@section('title', 'Editar Riesgo')
@section('page-title', 'Editar Riesgo R-' . str_pad($riesgo->id, 3, '0', STR_PAD_LEFT))

@section('content')
<div class="row row-cards">
    <div class="col-lg-10 offset-lg-1">
        <form action="{{ route('riesgos.update', $riesgo) }}" method="POST">
            @csrf
            @method('PUT')
            @include('riesgos._form')
            <div class="text-end mb-4">
                <a href="{{ route('riesgos.index') }}" class="btn btn-link link-secondary me-2">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-2"></i> Actualizar Riesgo</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
    @stack('riesgo-scripts')
@endsection
