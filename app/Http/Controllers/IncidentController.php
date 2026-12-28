<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Http\Requests\StoreIncidentRequest;
use App\Http\Requests\UpdateIncidentStatusRequest;
use App\Models\Incident;
use App\Models\User;
use App\Services\IncidentStatusService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function __construct(private readonly IncidentStatusService $statusService) {}

    public function index(Request $request): View
    {
        $listQuery = $this->listQuery($request);
        $incidents = $this->filteredIncidents($listQuery)
            ->withCount('comments')
            ->latest()
            ->latest('id')
            ->get();

        return view('incidents.index', [
            'incidents' => $incidents,
            'statusCounts' => $incidents->countBy(fn (Incident $incident): string => $incident->status->value),
            'filters' => $listQuery,
            'assignees' => User::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        $incident = $this->statusService->create($request->validated());

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Incidencia creada correctamente.');
    }

    public function show(Request $request, Incident $incident): View
    {
        $listQuery = $this->listQuery($request);

        $incident->load([
            'logs' => fn (HasMany $query): HasMany => $query->latest()->latest('id'),
            'comments' => fn (HasMany $query): HasMany => $query->oldest()->oldest('id'),
        ]);

        return view('incidents.show', [
            'incident' => $incident,
            'listQuery' => $listQuery,
            'previousId' => $incident->previousIdIn($this->filteredIncidents($listQuery)),
            'nextId' => $incident->nextIdIn($this->filteredIncidents($listQuery)),
        ]);
    }

    public function updateStatus(UpdateIncidentStatusRequest $request, Incident $incident): RedirectResponse
    {
        try {
            $incident = $this->statusService->changeStatus(
                $incident,
                IncidentStatus::from($request->validated('status')),
            );
        } catch (DomainException $exception) {
            // Another request changed the status after this one was validated.
            return back(fallback: route('incidents.show', $incident))
                ->withErrors(['status' => $exception->getMessage()]);
        }

        // Back, not a fixed route, so that the search in the URL is kept.
        return back(fallback: route('incidents.show', $incident))
            ->with('success', "Estado actualizado a «{$incident->status->label()}».");
    }

    /**
     * The search of the list, which the detail page keeps in its own URL.
     *
     * @return array<string, string>
     */
    private function listQuery(Request $request): array
    {
        $values = array_filter($request->only(['q', 'status', 'priority']), is_string(...));

        return array_filter(array_map(trim(...), $values), fn (string $value): bool => $value !== '');
    }

    /**
     * Unknown filter values are treated as "no filter".
     *
     * @param  array<string, string>  $listQuery
     * @return Builder<Incident>
     */
    private function filteredIncidents(array $listQuery): Builder
    {
        return Incident::query()
            ->withStatus(IncidentStatus::tryFrom($listQuery['status'] ?? ''))
            ->withPriority(IncidentPriority::tryFrom($listQuery['priority'] ?? ''))
            ->search($listQuery['q'] ?? '');
    }
}
