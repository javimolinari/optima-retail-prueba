<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Incidencias') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
          integrity="sha384-CK2SzKma4jA5H/MXDUU7i1TqZlCFaD4T01vtyDFvPlD97JQyS+IsSh1nI2EFbpyk" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="app-header text-white py-3 mb-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <a class="h5 mb-0 text-white text-decoration-none touch-target" href="{{ route('incidents.index') }}">{{ config('app.name') }}</a>
                <p class="mb-0 small text-white-50">Registra incidencias, sigue su estado y consulta quién cambió qué y cuándo.</p>
            </div>
            @auth
                <form class="d-flex align-items-center gap-3" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <span><i class="bi bi-person me-1" aria-hidden="true"></i>{{ auth()->user()->name }}</span>
                    <button class="btn btn-outline-light" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Cerrar sesión</button>
                </form>
            @endauth
        </div>
    </header>

    <main class="container pb-5">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">Revisa los campos marcados.</div>
        @endif

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script src="{{ asset('js/incidents.js') }}"></script>
</body>
</html>
