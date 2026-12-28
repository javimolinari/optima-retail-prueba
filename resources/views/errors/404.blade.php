@extends('layouts.app')

@section('title', 'Página no encontrada')

@section('content')
    <section class="surface text-center p-5">
        <h1>Página no encontrada</h1>
        <p class="text-secondary">La incidencia o la página que buscas no existe o se ha eliminado.</p>
        <div><a class="btn btn-primary" href="{{ route('incidents.index') }}">Ver todas las incidencias</a></div>
    </section>
@endsection
