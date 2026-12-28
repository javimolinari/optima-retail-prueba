<?php

declare(strict_types=1);

namespace App\Http\Requests;

class LoginRequest extends IncidentFormRequest
{
    /**
     * @return array<string, array<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email', 'max:255'],
            'password' => ['bail', 'required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.*' => 'Escribe un correo electrónico válido.',
            'password.*' => 'Escribe tu contraseña.',
        ];
    }
}
