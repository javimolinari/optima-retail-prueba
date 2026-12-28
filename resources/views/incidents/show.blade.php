@extends('layouts.app')

@section('title', "Incidencia #{$incident->id}")

@section('content')
    <a class="d-inline-block mb-3 touch-target" href="{{ route('incidents.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Volver al listado</a>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="surface p-4 mb-4">
                <h1 class="text-break">#{{ $incident->id }} · {{ $incident->title }}</h1>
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
            </section>

            <section class="surface p-4">
                <h2><i class="bi bi-chat-left-text me-2" aria-hidden="true"></i>Comentarios ({{ $incident->comments->count() }})</h2>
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
            </section>
        </div>

        <div class="col-lg-5">
            <section class="surface p-4 mb-4">
                <h2 class="mb-3">Cambiar estado</h2>
                <form id="status-form" method="POST" action="{{ route('incidents.status.update', $incident) }}" novalidate>
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="new-status">Nuevo estado</label>
                    <select id="new-status" name="status" autocomplete="off" @class(['form-select', 'is-invalid' => $errors->has('status')])>
                        <option value="">{{ $incident->status->label() }} (estado actual)</option>
                        @foreach ($incident->status->allowedTransitions() as $target)
                            <option value="{{ $target->value }}" data-label="{{ $target->label() }}">
                                {{ $target->label() }}{{ $incident->status->isReopening($target) ? ' (reabrir)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')<div class="invalid-feedback" role="alert">{{ $message }}</div>@enderror
                    <noscript><button class="btn btn-primary mt-3" type="submit">Cambiar estado</button></noscript>
                </form>
            </section>

            <section class="surface p-4">
                <h2 class="mb-3"><i class="bi bi-clock-history me-2" aria-hidden="true"></i>Historial de cambios</h2>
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
            </section>
        </div>
    </div>

    <div class="modal fade" id="status-modal" tabindex="-1" aria-labelledby="status-modal-title" aria-describedby="status-modal-text" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="status-modal-title">Confirmar cambio de estado</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="status-modal-text">
                    La incidencia #{{ $incident->id }} pasará de «{{ $incident->status->label() }}» a
                    <strong>«<span id="status-modal-target"></span>»</strong>. El cambio quedará en el historial.
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-primary" type="submit" form="status-form" id="status-modal-confirm">Cambiar estado</button>
                </div>
            </div>
        </div>
    </div>
@endsection
