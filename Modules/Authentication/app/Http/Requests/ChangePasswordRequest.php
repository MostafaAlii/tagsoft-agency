<?php

declare(strict_types=1);

namespace Authentication\Http\Requests;

use Authentication\Contracts\PasswordPolicyInterface;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'new_password' => [
                ...app(PasswordPolicyInterface::class)->rules(),
                'confirmed',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => trans('authentication::dashboard/auth.current_password_required'),
            'current_password.string'   => trans('authentication::dashboard/auth.current_password_string'),
            'new_password.required'     => trans('authentication::dashboard/auth.new_password_required'),
            'new_password.string'       => trans('authentication::dashboard/auth.new_password_string'),
            'new_password.min'          => trans('authentication::dashboard/auth.new_password_min'),
            'new_password.confirmed'    => trans('authentication::dashboard/auth.new_password_confirmed'),
            'new_password.mixed'        => trans('authentication::dashboard/auth.new_password_mixed'),
            'new_password.numbers'      => trans('authentication::dashboard/auth.new_password_numbers'),
            'new_password.symbols'      => trans('authentication::dashboard/auth.new_password_symbols'),
            'new_password.uncompromised' => trans('authentication::dashboard/auth.new_password_uncompromised'),
        ];
    }

    public function attributes(): array
    {
        return [
            'current_password' => trans('authentication::dashboard/auth.attributes.current_password'),
            'new_password'     => trans('authentication::dashboard/auth.attributes.new_password'),
        ];
    }
}