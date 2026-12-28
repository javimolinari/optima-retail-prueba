<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Http\Requests\StoreIncidentRequest;
use App\Http\Requests\UpdateIncidentStatusRequest;
use App\Models\Incident;
use App\Services\IncidentStatusService;
use DomainException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function __construct(private readonly IncidentStatusService $statusService) {}

    public function index(Request $request): View
    {
        // Unknown or malformed filter values are treated as "no filter".
        $status = IncidentStatus::tryFrom($this->queryText($request, 'status'));
        $priority = IncidentPriority::tryFrom($this->queryText($request, 'priority'));
        $search = $this->queryText($request, 'q');

        $incidents = Incident::query()
            ->withStatus($status)
            ->withPriority($priority)
            ->search($search)
            ->withCount('comments')
            ->latest()
            ->latest('id')
            ->get();

        return view('incidents.index', [
            'incidents' => $incidents,
            'statusCounts' => $incidents->countBy(fn (Incident $incident): string => $incident->status->value),
            'filters' => ['status' => $status, 'priority' => $priority, 'q' => $search],
        ]);
    }

    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        $actorName = $request->validated('actor_name');
        $request->session()->put('actor_name', $actorName);

        $incident = $this->statusService->create($request->safe()->except('actor_name'), $actorName);

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Incidencia creada correctamente.');
    }

    public function show(Incident $incident): View
    {
        $incident->load([
            'logs' => fn (HasMany $query): HasMany => $query->latest()->latest('id'),
            'comments' => fn (HasMany $query): HasMany => $query->oldest()->oldest('id'),
        ]);

        return view('incidents.show', ['incident' => $incident]);
    }

    public function updateStatus(UpdateIncidentStatusRequest $request, Incident $incident): RedirectResponse
    {
        $actorName = $request->validated('actor_name');
        $request->session()->put('actor_name', $actorName);

        try {
            $incident = $this->statusService->changeStatus(
                $incident,
                IncidentStatus::from($request->validated('status')),
                $actorName,
            );
        } catch (DomainException $exception) {
            // Another request changed the status after this one was validated.
            return redirect()
                ->route('incidents.show', $incident)
                ->withErrors(['status' => $exception->getMessage()]);
        }

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', "Estado actualizado a «{$incident->status->label()}».");
    }

    private function queryText(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }
}
