<?php

namespace App\Http\Requests;

use App\Services\SecretService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSecretRequest extends FormRequest
{
    // Niet afhankelijk van de Referer-header, want die versturen we niet.
    protected $redirectRoute = 'secrets.create';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'max:1000'],
            'expires_in' => ['required', Rule::in(array_keys(SecretService::LIFETIMES))],
            'unlimited' => ['sometimes', 'boolean'],
            'max_views' => ['exclude_if:unlimited,1', 'required', 'integer', 'between:1,99'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Vul een wachtwoord in.',
            'password.string' => 'Vul een geldig wachtwoord in.',
            'password.max' => 'Het wachtwoord mag maximaal 1000 tekens zijn.',
            'expires_in.required' => 'Kies een geldigheidsduur.',
            'expires_in.in' => 'Kies een geldigheidsduur uit de lijst.',
            'unlimited.boolean' => 'Ongeldige keuze.',
            'max_views.required' => 'Vul het aantal keer in of kies onbeperkt.',
            'max_views.integer' => 'Het aantal keer moet een heel getal zijn.',
            'max_views.between' => 'Kies een aantal van 1 tot en met 99.',
        ];
    }
}
