<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Gives the user a field-level error for a forbidden transition. The service
 * repeats the check under a row lock, which is the one that actually counts.
 */
class UpdateIncidentStatusRequest extends FormRequest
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
                Rule::in(array_column(IncidentStatus::cases(), 'value')),
                $this->validateTransition(...),
            ],
            'actor_name' => ['bail', 'required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Selecciona el nuevo estado.',
            'status.string' => 'El estado seleccionado no es válido.',
            'status.in' => 'El estado seleccionado no es válido.',
            'actor_name.required' => 'Indica tu nombre para registrar el cambio.',
            'actor_name.string' => 'Tu nombre debe ser un texto.',
            'actor_name.max' => 'Tu nombre no puede superar los :max caracteres.',
        ];
    }

    private function validateTransition(string $attribute, string $value, Closure $fail): void
    {
        /** @var Incident $incident */
        $incident = $this->route('incident');
        $target = IncidentStatus::from($value);

        if (! $incident->status->canTransitionTo($target)) {
            $fail("Una incidencia en estado «{$incident->status->label()}» no puede pasar a «{$target->label()}».");
        }
    }

    /**
     * Rejected input is flashed from the original request back into the form.
     * Blade cannot print an array, so non-text values (title[]=x) are dropped.
     */
    protected function failedValidation(Validator $validator): void
    {
        request()->merge(array_map(
            fn (mixed $value): ?string => is_string($value) ? $value : null,
            request()->only(array_keys($this->rules())),
        ));

        parent::failedValidation($validator);
    }
}
