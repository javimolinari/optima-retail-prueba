<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentCommentRequest extends FormRequest
{
    /**
     * @return array<string, array<string>>
     */
    public function rules(): array
    {
        return [
            'author_name' => ['bail', 'required', 'string', 'max:120'],
            'body' => ['bail', 'required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'author_name.required' => 'Indica tu nombre para firmar el comentario.',
            'author_name.string' => 'Tu nombre debe ser un texto.',
            'author_name.max' => 'Tu nombre no puede superar los :max caracteres.',
            'body.required' => 'Escribe un comentario.',
            'body.string' => 'El comentario debe ser un texto.',
            'body.max' => 'El comentario no puede superar los :max caracteres.',
        ];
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
