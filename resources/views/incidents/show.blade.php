@extends('layouts.app')

@section('title', "Incidencia #{$incident->id}")

@section('content')
    <a class="d-inline-block mb-3" href="{{ route('incidents.index') }}">← Volver al listado</a>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card card-body mb-4">
                <h1 class="h4 text-break">#{{ $incident->id }} · {{ $incident->title }}</h1>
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

            <section class="card card-body">
                <h2 class="h5">Comentarios ({{ $incident->comments->count() }})</h2>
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
                        <label class="form-label" for="author_name">Tu nombre</label>
                        <input id="author_name" name="author_name" maxlength="120" value="{{ old('author_name', session('actor_name')) }}"
                               @class(['form-control', 'is-invalid' => $errors->has('author_name')])>
                        @error('author_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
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
            <section class="card card-body mb-4">
                <h2 class="h5">Cambiar estado</h2>
                <form id="status-form" method="POST" action="{{ route('incidents.status.update', $incident) }}" novalidate>
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label" for="actor_name">Tu nombre</label>
                        <input id="actor_name" name="actor_name" maxlength="120" value="{{ old('actor_name', session('actor_name')) }}"
                               @class(['form-control', 'is-invalid' => $errors->has('actor_name')])>
                        @error('actor_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($incident->status->allowedTransitions() as $target)
                            <button class="btn btn-outline-dark" type="submit" name="status" value="{{ $target->value }}"
                                    data-target-label="{{ $target->label() }}">
                                {{ $incident->status->isReopening($target) ? 'Reabrir' : "Pasar a «{$target->label()}»" }}
                            </button>
                        @endforeach
                    </div>
                    @error('status')<div class="text-danger small mt-2" role="alert">{{ $message }}</div>@enderror
                </form>
            </section>

            <section class="card card-body">
                <h2 class="h5">Historial de cambios</h2>
                <ol class="list-unstyled mb-0">
                    @forelse ($incident->logs as $log)
                        <li class="border-bottom py-2">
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
                <p class="small text-secondary mt-2 mb-0">Horas en {{ config('app.timezone') }}.</p>
            </section>
        </div>
    </div>
@endsection
