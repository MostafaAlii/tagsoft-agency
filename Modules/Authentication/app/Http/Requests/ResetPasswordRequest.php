<?php

declare(strict_types=1);

namespace Authentication\Http\Requests;

use Authentication\Contracts\PasswordPolicyInterface;
use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'email'],
            'token'    => ['required', 'string'],
            'password' => [
                ...app(PasswordPolicyInterface::class)->rules(),
                'confirmed',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            // Email
            'email.required' => trans('authentication::dashboard/auth.email_required'),
            'email.email'    => trans('authentication::dashboard/auth.email_invalid'),

            // Token
            'token.required' => trans('authentication::dashboard/auth.token_required'),
            'token.string'   => trans('authentication::dashboard/auth.token_string'),

            'password.required'     => trans('authentication::dashboard/auth.password_required'),
            'password.string'       => trans('authentication::dashboard/auth.password_string'),
            'password.min'          => trans('authentication::dashboard/auth.password_min'),
            'password.confirmed'    => trans('authentication::dashboard/auth.password_confirmed'),
            'password.mixed'        => trans('authentication::dashboard/auth.password_mixed'),
            'password.numbers'      => trans('authentication::dashboard/auth.password_numbers'),
            'password.symbols'      => trans('authentication::dashboard/auth.password_symbols'),
            'password.uncompromised' => trans('authentication::dashboard/auth.password_uncompromised'),
        ];
    }

    public function attributes(): array
    {
        return [
            'email'    => trans('authentication::dashboard/auth.attributes.email'),
            'token'    => trans('authentication::dashboard/auth.attributes.token'),
            'password' => trans('authentication::dashboard/auth.attributes.password'),
        ];
    }
}