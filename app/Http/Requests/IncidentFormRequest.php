<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for the application's forms, whose fields are all plain text.
 */
abstract class IncidentFormRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    abstract public function rules(): array;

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
