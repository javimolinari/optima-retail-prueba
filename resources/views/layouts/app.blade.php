<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Incidencias') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <style>
        .user-text { white-space: pre-line; overflow-wrap: anywhere; }

        /* Below Bootstrap's md breakpoint each table row becomes a stacked card. */
        @media (max-width: 767.98px) {
            .incident-table thead { display: none; }
            .incident-table, .incident-table tbody { display: block; }
            .incident-table tr {
                display: block;
                margin-bottom: .75rem;
                padding: .5rem .25rem;
                border: 1px solid var(--bs-border-color);
                border-radius: var(--bs-border-radius);
            }
            .incident-table td {
                display: flex;
                justify-content: space-between;
                gap: 1rem;
                padding: .25rem .75rem;
                border: 0;
                overflow-wrap: anywhere;
            }
            .incident-table td::before {
                content: attr(data-label);
                flex-shrink: 0;
                color: var(--bs-secondary-color);
            }
            .incident-table td.incident-title { display: block; }
            .incident-table td.incident-title::before { content: none; }
        }
    </style>
</head>
<body class="bg-body-tertiary">
    <header class="bg-dark text-white py-3 mb-4">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <a class="h4 text-white text-decoration-none" href="{{ route('incidents.index') }}">{{ config('app.name') }}</a>
                <p class="mb-0 small text-white-50">Registra incidencias, sigue su estado y consulta quién cambió qué y cuándo.</p>
            </div>
            @auth
                <form class="d-flex align-items-center gap-3" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <span>{{ auth()->user()->name }}</span>
                    <button class="btn btn-outline-light" type="submit">Cerrar sesión</button>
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
