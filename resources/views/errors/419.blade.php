@extends('layouts.app')

@section('title', 'La página ha caducado')

@section('content')
    <section class="surface text-center p-5">
        <h1>La página ha caducado</h1>
        <p class="text-secondary">No se ha guardado nada. Vuelve a abrir el formulario y envíalo de nuevo.</p>
        <div><a class="btn btn-primary" href="{{ route('incidents.index') }}">Ver todas las incidencias</a></div>
    </section>
@endsection
