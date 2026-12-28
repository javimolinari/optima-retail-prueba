<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreIncidentCommentRequest;
use App\Models\Incident;
use Illuminate\Http\RedirectResponse;

class IncidentCommentController extends Controller
{
    public function store(StoreIncidentCommentRequest $request, Incident $incident): RedirectResponse
    {
        $request->session()->put('actor_name', $request->validated('author_name'));

        $incident->comments()->create($request->validated());

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Comentario añadido.');
    }
}
