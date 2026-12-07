<?php
declare(strict_types=1);
namespace Authentication\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class LoginRequest extends FormRequest {
    public function authorize(): bool {
        return true;
    }

    public function rules(): array {
        return [
            'email'    => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => trans('authentication::dashboard/auth.email_required'),
            'email.email'       => trans('authentication::dashboard/auth.email_invalid'),
            'password.required' => trans('authentication::dashboard/auth.password_required'),
            'password.string'   => trans('authentication::dashboard/auth.password_string'),
            'password.min'      => trans('authentication::dashboard/auth.password_min'),
        ];
    }

    public function attributes(): array
    {
        return [
            'email'    => trans('authentication::dashboard/auth.attributes.email'),
            'password' => trans('authentication::dashboard/auth.attributes.password'),
        ];
    }
}