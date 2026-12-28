<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\IncidentPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['bail', 'required', 'string', 'max:160'],
            'description' => ['bail', 'nullable', 'string', 'max:5000'],
            'priority' => ['bail', 'required', 'string', Rule::in(array_column(IncidentPriority::cases(), 'value'))],
            'requester_name' => ['bail', 'required', 'string', 'max:120'],
            'assigned_to' => ['bail', 'nullable', 'string', 'max:120'],
            'actor_name' => ['bail', 'required', 'string', 'max:120'],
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
            'priority.in' => 'La prioridad seleccionada no es válida.',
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
            'actor_name' => 'tu nombre',
        ];
    }
}
