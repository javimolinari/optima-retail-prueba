@extends('layouts.app')

@section('title', 'Iniciar sesión')

@section('content')
    <div class="row justify-content-center">
        <section class="col-md-8 col-lg-5">
            <form class="surface p-4" method="POST" action="{{ route('login.store') }}" novalidate>
                @csrf
                <h1 class="mb-3">Iniciar sesión</h1>
                <div class="mb-3">
                    <label class="form-label" for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" autofocus
                           @class(['form-control', 'is-invalid' => $errors->has('email')])>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Contraseña</label>
                    <input id="password" name="password" type="password" autocomplete="current-password"
                           @class(['form-control', 'is-invalid' => $errors->has('password')])>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary w-100" type="submit">Entrar</button>
            </form>
        </section>
    </div>
@endsection
