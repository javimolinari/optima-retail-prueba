@extends('layouts.app')

@section('title', 'Listado')

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h1 class="mb-0">Incidencias</h1>
        <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#new-incident"
                aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="new-incident">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>Nueva incidencia
        </button>
    </div>

    <section id="new-incident" @class(['collapse', 'show' => $errors->any()])>
        <form class="surface mb-4" method="POST" action="{{ route('incidents.store') }}" novalidate>
            @csrf
            <h2 class="surface-header px-4">Nueva incidencia</h2>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-lg-8">
                        <label class="form-label" for="title">Título</label>
                        <input id="title" name="title" maxlength="160" value="{{ old('title') }}"
                               @class(['form-control', 'is-invalid' => $errors->has('title')])>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label" for="new-priority">Prioridad</label>
                        <select id="new-priority" name="priority" @class(['form-select', 'is-invalid' => $errors->has('priority')])>
                            <option value="">Selecciona…</option>
                            @foreach (App\Enums\IncidentPriority::cases() as $priority)
                                <option value="{{ $priority->value }}" @selected(old('priority') === $priority->value)>{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                        @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Descripción <span class="text-secondary">(opcional)</span></label>
                        <textarea id="description" name="description" rows="3"
                                  @class(['form-control', 'is-invalid' => $errors->has('description')])>{{ old('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label" for="requester_name">Solicitante</label>
                        <input id="requester_name" name="requester_name" maxlength="120" value="{{ old('requester_name') }}"
                               @class(['form-control', 'is-invalid' => $errors->has('requester_name')])>
                        @error('requester_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label" for="assigned_to">Asignada a <span class="text-secondary">(opcional)</span></label>
                        <select id="assigned_to" name="assigned_to" @class(['form-select', 'is-invalid' => $errors->has('assigned_to')])>
                            <option value="">Sin asignar</option>
                            @foreach ($assignees as $name)
                                <option value="{{ $name }}" @selected(old('assigned_to') === $name)>{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('assigned_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="mt-3">
                    <button class="btn btn-primary" type="submit">Crear incidencia</button>
                </div>
            </div>
        </form>
    </section>

    <form class="surface mb-3" method="GET" action="{{ route('incidents.index') }}">
        <h2 class="surface-header px-3">Buscar en todas las incidencias</h2>
        <div class="p-3">
            <div class="row g-2 align-items-end">
                <div class="col-lg-5">
                    <label class="form-label small" for="q">Texto</label>
                    <input class="form-control" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}"
                           placeholder="Título, descripción, solicitante o asignado">
                </div>
                <div class="col-lg-2">
                    <label class="form-label small" for="filter-status">Estado</label>
                    <select class="form-select" id="filter-status" name="status">
                        <option value="">Todos</option>
                        @foreach (App\Enums\IncidentStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2">
                    <label class="form-label small" for="filter-priority">Prioridad</label>
                    <select class="form-select" id="filter-priority" name="priority">
                        <option value="">Todas</option>
                        @foreach (App\Enums\IncidentPriority::cases() as $priority)
                            <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>{{ $priority->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 d-grid d-lg-flex gap-2">
                    <button class="btn btn-outline-dark flex-fill" type="submit"><i class="bi bi-search" aria-hidden="true"></i>Buscar</button>
                    <a class="btn btn-outline-secondary" href="{{ route('incidents.index') }}">Limpiar</a>
                </div>
            </div>
        </div>
    </form>

    <section class="surface mb-3" aria-labelledby="status-counts-title">
        <h2 class="surface-header px-3" id="status-counts-title">Resultados por estado</h2>
        <div class="p-3">
            <div class="row g-2">
                @foreach (App\Enums\IncidentStatus::cases() as $status)
                    <div class="col-6 col-lg-3">
                        <span class="count" data-counter="{{ $status->value }}">{{ $statusCounts->get($status->value, 0) }}</span>
                        <span class="text-secondary d-none" data-counter-total>de {{ $statusCounts->get($status->value, 0) }}</span>
                        <x-status-badge class="align-text-bottom" :status="$status" />
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($incidents->isNotEmpty())
        <section class="surface mb-3" id="quick-filter" aria-labelledby="quick-filter-title">
            <h2 class="surface-header px-3" id="quick-filter-title">Filtro rápido sobre estos {{ $incidents->count() }} resultados</h2>
            <div class="p-3">
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-outline-dark active" type="button" data-quick-status="" aria-pressed="true">Todas</button>
                    @foreach (App\Enums\IncidentStatus::cases() as $status)
                        <button class="btn btn-outline-dark" type="button" data-quick-status="{{ $status->value }}" aria-pressed="false">{{ $status->label() }}</button>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="surface overflow-hidden" aria-labelledby="incident-list-title">
        <h2 class="surface-header px-3" id="incident-list-title">Listado de incidencias</h2>
        @if ($incidents->isEmpty())
            <div class="text-center p-5">
                <i class="bi bi-inbox fs-1 text-secondary" aria-hidden="true"></i>
                <h3 class="fs-5">No hay incidencias que coincidan con la búsqueda</h3>
                <p class="text-secondary">Prueba con otro texto o quita algún filtro.</p>
                <a class="btn btn-primary" href="{{ route('incidents.index') }}">Ver todas las incidencias</a>
            </div>
        @else
            <table class="table table-hover align-middle incident-table">
                <thead>
                    <tr>
                        <th scope="col">Incidencia</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Prioridad</th>
                        <th scope="col">Solicitante</th>
                        <th scope="col">Asignada a</th>
                        <th scope="col">Comentarios</th>
                        <th scope="col">Creada</th>
                        <th scope="col"><span class="visually-hidden">Detalle</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($incidents as $incident)
                        <tr data-status="{{ $incident->status->value }}">
                            <td class="incident-title text-break">
                                <span class="incident-number text-nowrap">#{{ $incident->id }}</span>
                                <span class="fw-semibold">{{ $incident->title }}</span>
                            </td>
                            <td><x-status-badge :status="$incident->status" /></td>
                            <td><x-priority-badge :priority="$incident->priority" /></td>
                            <td data-label="Solicitante">{{ $incident->requester_name }}</td>
                            <td data-label="Asignada a">{{ $incident->assigned_to ?? 'Sin asignar' }}</td>
                            <td data-label="Comentarios">{{ $incident->comments_count }}</td>
                            <td data-label="Creada">{{ $incident->created_at->format('d/m/Y H:i') }}</td>
                            {{-- On small screens this link covers the whole header of the card. --}}
                            <td class="incident-open">
                                <a class="btn btn-outline-primary" href="{{ route('incidents.show', ['incident' => $incident, ...$filters]) }}"
                                   aria-label="Ver la incidencia #{{ $incident->id }}: {{ $incident->title }}">
                                    <span class="d-none d-lg-inline">Ver</span><i class="bi bi-chevron-right" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="text-center p-5 d-none" id="quick-filter-empty">
                <i class="bi bi-inbox fs-1 text-secondary" aria-hidden="true"></i>
                <h3 class="fs-5">Ninguno de estos resultados tiene ese estado</h3>
                <button class="btn btn-primary" type="button" data-quick-status="">Mostrar todos los resultados</button>
            </div>
        @endif
    </section>
    <p class="small text-secondary mt-3">Horas en {{ config('app.timezone') }}.</p>
@endsection
