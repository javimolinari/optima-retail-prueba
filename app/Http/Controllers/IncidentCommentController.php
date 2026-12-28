<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreIncidentCommentRequest;
use App\Models\Incident;
use App\Services\IncidentStatusService;
use Illuminate\Http\RedirectResponse;

class IncidentCommentController extends Controller
{
    public function __construct(private readonly IncidentStatusService $statusService) {}

    public function store(StoreIncidentCommentRequest $request, Incident $incident): RedirectResponse
    {
        $this->statusService->addComment($incident, $request->validated('body'));

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Comentario añadido.');
    }
}
