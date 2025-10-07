<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadImagesRequest extends FormRequest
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
            'name'         => ['required','string','max:200'],
            'price'        => ['required','numeric','min:0','max:999999999.99'],

            // 'product_id' => ['required','integer','exists:products,id'],
            'images'      => ['required','array','min:1','max:5'],
            'images.*'    => ['required','image','mimes:jpg,jpeg,png,webp,avif','max:10240'], // 5MB
            'is_primary'  => ['sometimes','boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'images.*.max' => 'Each image must be 5 MB or smaller.',
        ];
    }
}
