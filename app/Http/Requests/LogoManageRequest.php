<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LogoManageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
            'logo'         => ['required', 'file','image','mimes:jpg,jpeg,png,webp,avif','max:2048'],
            'optimize' => ['sometimes','boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.max' => 'Logo must be 2 MB or smaller.',
        ];
    }
}
