<?php

declare(strict_types=1);

namespace App\Http\Requests;

class StoreIncidentCommentRequest extends IncidentFormRequest
{
    /**
     * @return array<string, array<string>>
     */
    public function rules(): array
    {
        return [
            'body' => ['bail', 'required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => 'Escribe un comentario.',
            'body.string' => 'El comentario debe ser un texto.',
            'body.max' => 'El comentario no puede superar los :max caracteres.',
        ];
    }
}
