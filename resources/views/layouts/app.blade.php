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
    <header class="app-header text-white py-1 py-lg-3 mb-3 mb-lg-4">
        <div class="container d-flex justify-content-between align-items-center gap-2 gap-lg-3">
            <div>
                <a class="app-name text-white text-decoration-none touch-target" href="{{ route('incidents.index') }}">{{ config('app.name') }}</a>
                <p class="d-none d-lg-block mb-0 small text-white-50">Registra incidencias, sigue su estado y consulta quién cambió qué y cuándo.</p>
            </div>
            @auth
                <form class="d-flex align-items-center gap-lg-3" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <span class="d-none d-lg-inline"><i class="bi bi-person me-1" aria-hidden="true"></i>{{ auth()->user()->name }}</span>
                    <div class="dropdown d-lg-none">
                        <button class="btn btn-outline-light" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Usuario">
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end px-3">{{ auth()->user()->name }}</div>
                    </div>
                    <button class="btn btn-outline-light" type="submit" aria-label="Cerrar sesión">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i><span class="d-none d-lg-inline">Cerrar sesión</span>
                    </button>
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
