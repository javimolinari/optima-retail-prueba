@extends('layouts.app')

@section('title', 'Listado')

@section('content')
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Incidencias</h1>
        <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#new-incident"
                aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="new-incident">
            Nueva incidencia
        </button>
    </div>

    <section id="new-incident" @class(['collapse', 'show' => $errors->any()])>
        <form class="card card-body mb-4" method="POST" action="{{ route('incidents.store') }}" novalidate>
            @csrf
            <h2 class="h5">Nueva incidencia</h2>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="title">Título</label>
                    <input id="title" name="title" maxlength="160" value="{{ old('title') }}"
                           @class(['form-control', 'is-invalid' => $errors->has('title')])>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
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
                <div class="col-md-4">
                    <label class="form-label" for="requester_name">Solicitante</label>
                    <input id="requester_name" name="requester_name" maxlength="120" value="{{ old('requester_name') }}"
                           @class(['form-control', 'is-invalid' => $errors->has('requester_name')])>
                    @error('requester_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="assigned_to">Asignada a <span class="text-secondary">(opcional)</span></label>
                    <input id="assigned_to" name="assigned_to" maxlength="120" value="{{ old('assigned_to') }}"
                           @class(['form-control', 'is-invalid' => $errors->has('assigned_to')])>
                    @error('assigned_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="actor_name">Tu nombre</label>
                    <input id="actor_name" name="actor_name" maxlength="120" value="{{ old('actor_name', session('actor_name')) }}"
                           @class(['form-control', 'is-invalid' => $errors->has('actor_name')])>
                    @error('actor_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Quién la registra. Se recordará durante la sesión.</div>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary" type="submit">Crear incidencia</button>
            </div>
        </form>
    </section>

    <form class="card card-body mb-3" method="GET" action="{{ route('incidents.index') }}">
        <h2 class="h6">Buscar en todas las incidencias</h2>
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small" for="q">Texto</label>
                <input class="form-control" type="search" id="q" name="q" value="{{ $filters['q'] }}"
                       placeholder="Título, descripción, solicitante o asignado">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small" for="filter-status">Estado</label>
                <select class="form-select" id="filter-status" name="status">
                    <option value="">Todos</option>
                    @foreach (App\Enums\IncidentStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small" for="filter-priority">Prioridad</label>
                <select class="form-select" id="filter-priority" name="priority">
                    <option value="">Todas</option>
                    @foreach (App\Enums\IncidentPriority::cases() as $priority)
                        <option value="{{ $priority->value }}" @selected($filters['priority'] === $priority)>{{ $priority->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-dark flex-fill" type="submit">Buscar</button>
                <a class="btn btn-outline-secondary" href="{{ route('incidents.index') }}">Limpiar</a>
            </div>
        </div>
    </form>

    <section class="card card-body mb-3" aria-label="Resultados por estado">
        <div class="row g-2 mb-3 text-center">
            @foreach (App\Enums\IncidentStatus::cases() as $status)
                <div class="col-6 col-md-3">
                    <div class="border rounded p-2 h-100">
                        <div class="fs-4 fw-semibold lh-1 mb-1">
                            <span data-counter="{{ $status->value }}">{{ $statusCounts->get($status->value, 0) }}</span>
                            <span class="fs-6 fw-normal text-secondary d-none" data-counter-total>de {{ $statusCounts->get($status->value, 0) }}</span>
                        </div>
                        <x-status-badge :status="$status" />
                    </div>
                </div>
            @endforeach
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2" id="quick-filter" role="group" aria-label="Filtro rápido por estado">
            <span class="small text-secondary">Filtro rápido sobre estos {{ $incidents->count() }} resultados:</span>
            <button class="btn btn-sm btn-outline-dark active" type="button" data-quick-status="" aria-pressed="true">Todas</button>
            @foreach (App\Enums\IncidentStatus::cases() as $status)
                <button class="btn btn-sm btn-outline-dark" type="button" data-quick-status="{{ $status->value }}" aria-pressed="false">{{ $status->label() }}</button>
            @endforeach
        </div>
    </section>

    @if ($incidents->isEmpty())
        <p class="alert alert-light border">No hay incidencias que coincidan con la búsqueda.</p>
    @else
        <table class="table table-hover align-middle bg-body incident-table">
            <thead>
                <tr>
                    <th scope="col">Incidencia</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Prioridad</th>
                    <th scope="col">Solicitante</th>
                    <th scope="col">Asignada a</th>
                    <th scope="col">Comentarios</th>
                    <th scope="col">Creada</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($incidents as $incident)
                    <tr data-status="{{ $incident->status->value }}">
                        <td class="incident-title text-break">
                            <span class="text-secondary">#{{ $incident->id }}</span>
                            <a class="fw-semibold" href="{{ route('incidents.show', $incident) }}">{{ $incident->title }}</a>
                        </td>
                        <td data-label="Estado"><x-status-badge :status="$incident->status" /></td>
                        <td data-label="Prioridad"><x-priority-badge :priority="$incident->priority" /></td>
                        <td data-label="Solicitante">{{ $incident->requester_name }}</td>
                        <td data-label="Asignada a">{{ $incident->assigned_to ?? 'Sin asignar' }}</td>
                        <td data-label="Comentarios">{{ $incident->comments_count }}</td>
                        <td data-label="Creada">{{ $incident->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="alert alert-light border d-none" id="quick-filter-empty">Ninguno de estos resultados tiene el estado seleccionado.</p>
        <p class="small text-secondary">Horas en {{ config('app.timezone') }}.</p>
    @endif
@endsection
