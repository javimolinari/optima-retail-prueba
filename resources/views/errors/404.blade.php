@extends('layouts.app')

@section('title', 'Página no encontrada')

@section('content')
    <section class="card card-body text-center py-5">
        <h1 class="h3">Página no encontrada</h1>
        <p class="text-secondary">La incidencia o la página que buscas no existe o se ha eliminado.</p>
        <div><a class="btn btn-primary" href="{{ route('incidents.index') }}">Ver todas las incidencias</a></div>
    </section>
@endsection
