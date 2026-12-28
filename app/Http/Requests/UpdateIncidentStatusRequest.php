<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use Illuminate\Validation\Rule;

/**
 * Gives the user a field-level error for a forbidden transition. The service
 * repeats the check under a row lock, which is the one that actually counts.
 */
class UpdateIncidentStatusRequest extends IncidentFormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'bail',
                'required',
                'string',
                Rule::enum(IncidentStatus::class),
                Rule::in(array_column($this->currentStatus()->allowedTransitions(), 'value')),
            ],
            'actor_name' => ['bail', 'required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $current = $this->currentStatus();
        $allowed = implode(', ', array_map(
            fn (IncidentStatus $status): string => "«{$status->label()}»",
            $current->allowedTransitions(),
        ));

        return [
            'status.required' => 'Selecciona el nuevo estado.',
            'status.string' => 'El estado seleccionado no es válido.',
            'status.enum' => 'El estado seleccionado no es válido.',
            'status.in' => "Una incidencia en estado «{$current->label()}» solo puede pasar a: {$allowed}.",
            'actor_name.required' => 'Indica tu nombre para registrar el cambio.',
            'actor_name.string' => 'Tu nombre debe ser un texto.',
            'actor_name.max' => 'Tu nombre no puede superar los :max caracteres.',
        ];
    }

    private function currentStatus(): IncidentStatus
    {
        /** @var Incident $incident */
        $incident = $this->route('incident');

        return $incident->status;
    }
}
