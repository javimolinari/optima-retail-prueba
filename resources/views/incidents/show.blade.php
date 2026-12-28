@extends('layouts.app')

@section('title', "Incidencia #{$incident->id}")

@section('content')
    {{-- Loaded before the content so that the slide starts with its first paint. --}}
    <script src="{{ asset('js/incident-slide.js') }}"></script>

    <a class="d-none d-lg-inline-block mb-3" href="{{ route('incidents.index', $listQuery) }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Volver al listado</a>

    <div class="row g-4 incident-detail">
        <div class="col-lg-8">
            <section class="surface mb-4">
                <h1 class="surface-header px-4 text-break">#{{ $incident->id }} · {{ $incident->title }}</h1>
                <div class="p-4">
                    <div class="mb-3">
                        <x-status-badge :status="$incident->status" />
                        <x-priority-badge :priority="$incident->priority" />
                    </div>
                    <p class="user-text">{{ $incident->description ?? 'Sin descripción.' }}</p>
                    <dl class="row mb-0 text-break">
                        <dt class="col-sm-4">Solicitante</dt>
                        <dd class="col-sm-8">{{ $incident->requester_name }}</dd>
                        <dt class="col-sm-4">Asignada a</dt>
                        <dd class="col-sm-8">{{ $incident->assigned_to ?? 'Sin asignar' }}</dd>
                        <dt class="col-sm-4">Creada</dt>
                        <dd class="col-sm-8">{{ $incident->created_at->format('d/m/Y H:i') }}</dd>
                        <dt class="col-sm-4">Última actualización</dt>
                        <dd class="col-sm-8 mb-0">{{ $incident->updated_at->format('d/m/Y H:i') }}</dd>
                    </dl>
                </div>
            </section>

            <section class="surface">
                <h2 class="surface-header px-4"><i class="bi bi-chat-left-text me-2" aria-hidden="true"></i>Comentarios ({{ $incident->comments->count() }})</h2>
                <div class="p-4 pt-3">
                    @forelse ($incident->comments as $comment)
                        <article class="border-bottom py-2">
                            <div class="small text-secondary text-break">
                                <strong class="text-body">{{ $comment->author_name }}</strong>
                                · {{ $comment->created_at->format('d/m/Y H:i') }}
                            </div>
                            <p class="mb-0 user-text">{{ $comment->body }}</p>
                        </article>
                    @empty
                        <p class="text-secondary">Todavía no hay comentarios.</p>
                    @endforelse

                    <form class="mt-3" method="POST" action="{{ route('incidents.comments.store', $incident) }}" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="body">Comentario</label>
                            <textarea id="body" name="body" rows="3"
                                      @class(['form-control', 'is-invalid' => $errors->has('body')])>{{ old('body') }}</textarea>
                            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary" type="submit">Añadir comentario</button>
                    </form>
                </div>
            </section>
        </div>

        {{-- Right sidebar on wide screens. On narrow ones it follows the incident details. --}}
        <div class="col-lg-4">
            <section class="surface h-100">
                <h2 class="surface-header px-4"><i class="bi bi-clock-history me-2" aria-hidden="true"></i>Historial de cambios</h2>
                <div class="p-4">
                    <ol class="timeline">
                        @forelse ($incident->logs as $log)
                            <li>
                                <div class="fw-semibold">
                                    {{ match ($log->action) {
                                        'created' => 'Incidencia creada',
                                        'status_changed' => 'Cambio de estado',
                                        'reopened' => 'Reapertura',
                                        default => $log->action,
                                    } }}
                                </div>
                                <div>
                                    @foreach (array_filter([$log->old_value, $log->new_value]) as $value)
                                        @if (! $loop->first) → @endif
                                        @if ($status = App\Enums\IncidentStatus::tryFrom($value))
                                            <x-status-badge :status="$status" />
                                        @else
                                            <code>{{ $value }}</code>
                                        @endif
                                    @endforeach
                                </div>
                                <div class="small text-secondary text-break">{{ $log->user_name }} · {{ $log->created_at->format('d/m/Y H:i:s') }}</div>
                                @if ($log->metadata['reconstructed'] ?? false)
                                    <div class="small text-danger-emphasis">Registro reconstruido por la herramienta de diagnóstico, no por una persona.</div>
                                @endif
                            </li>
                        @empty
                            <li class="text-secondary">Esta incidencia no tiene historial. Es una anomalía: ejecuta el diagnóstico.</li>
                        @endforelse
                    </ol>
                    <p class="small text-secondary mt-3 mb-0">Horas en {{ config('app.timezone') }}.</p>
                    <button class="btn btn-primary mt-3" type="button" data-bs-toggle="modal" data-bs-target="#status-modal">Cambiar estado</button>
                    @error('status')<div class="text-danger small mt-2" role="alert">{{ $message }}</div>@enderror
                </div>
            </section>
        </div>
    </div>

    <nav class="bottom-bar d-lg-none" aria-label="Navegación entre incidencias">
        <a class="btn btn-outline-dark" href="{{ route('incidents.index', $listQuery) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>Volver</a>
        <div class="d-flex gap-2">
            @foreach ([
                ['previous', $previousId, 'Incidencia anterior', 'bi-chevron-double-left'],
                ['next', $nextId, 'Incidencia siguiente', 'bi-chevron-double-right'],
            ] as [$direction, $id, $label, $icon])
                @if ($id === null)
                    <button class="btn btn-outline-dark" type="button" aria-label="{{ $label }}" disabled><i class="bi {{ $icon }}" aria-hidden="true"></i></button>
                @else
                    <a class="btn btn-outline-dark" href="{{ route('incidents.show', ['incident' => $id, ...$listQuery]) }}"
                       data-slide-to="{{ $direction }}" aria-label="{{ $label }}"><i class="bi {{ $icon }}" aria-hidden="true"></i></a>
                @endif
            @endforeach
        </div>
    </nav>

    <div class="modal fade" id="status-modal" tabindex="-1" aria-labelledby="status-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="{{ route('incidents.status.update', $incident) }}" novalidate>
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h2 class="modal-title" id="status-modal-title">Cambiar estado</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div id="status-step-choose">
                    <div class="modal-body">
                        <fieldset class="d-grid gap-2" aria-describedby="new-status-error">
                            <legend class="fs-6">Nuevo estado</legend>
                            @foreach ($incident->status->allowedTransitions() as $target)
                                <label class="status-option">
                                    <input class="form-check-input m-0" type="radio" name="status" value="{{ $target->value }}"
                                           data-label="{{ $target->label() }}" autocomplete="off" @checked($loop->count === 1)>
                                    {{ $target->label() }}{{ $incident->status->isReopening($target) ? ' (reabrir)' : '' }}
                                </label>
                            @endforeach
                        </fieldset>
                        <div class="d-none small text-danger mt-2" id="new-status-error" role="alert">Selecciona el nuevo estado.</div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Salir</button>
                        <button class="btn btn-primary" type="button" id="status-save">Guardar</button>
                    </div>
                </div>

                <div class="d-none" id="status-step-confirm">
                    <div class="modal-body" id="status-confirm-text">
                        ¿Seguro? La incidencia #{{ $incident->id }} pasará de «{{ $incident->status->label() }}» a
                        <strong>«<span id="status-modal-target"></span>»</strong> y el cambio quedará en el historial.
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" id="status-back">Volver</button>
                        <button class="btn btn-primary" type="submit" id="status-confirm" aria-describedby="status-confirm-text">Confirmar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
