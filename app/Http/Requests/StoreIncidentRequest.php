<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\IncidentPriority;
use App\Models\User;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends IncidentFormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['bail', 'required', 'string', 'max:160'],
            'description' => ['bail', 'nullable', 'string', 'max:5000'],
            'priority' => ['bail', 'required', 'string', Rule::enum(IncidentPriority::class)],
            'requester_name' => ['bail', 'required', 'string', 'max:120'],
            'assigned_to' => ['bail', 'nullable', 'string', 'max:120', Rule::in(User::query()->pluck('name'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'El campo «:attribute» es obligatorio.',
            'string' => 'El campo «:attribute» debe ser un texto.',
            'max' => 'El campo «:attribute» no puede superar los :max caracteres.',
            'priority.enum' => 'La prioridad seleccionada no es válida.',
            'assigned_to.in' => 'Selecciona uno de los usuarios disponibles.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'título',
            'description' => 'descripción',
            'priority' => 'prioridad',
            'requester_name' => 'solicitante',
            'assigned_to' => 'asignada a',
        ];
    }
}
