<?php

declare(strict_types=1);

namespace Authentication\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UnlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => trans('authentication::dashboard/lock_screen.password_required'),
            'password.string'   => trans('authentication::dashboard/lock_screen.password_string'),
        ];
    }

    public function attributes(): array
    {
        return [
            'password' => trans('authentication::dashboard/lock_screen.attributes.password'),
        ];
    }
}
