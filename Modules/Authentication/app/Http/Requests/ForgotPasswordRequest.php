<?php

declare(strict_types=1);

namespace Authentication\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => trans('authentication::dashboard/auth.email_required'),
            'email.email'    => trans('authentication::dashboard/auth.email_invalid'),
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => trans('authentication::dashboard/auth.attributes.email'),
        ];
    }
}