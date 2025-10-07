<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class ProductCreateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $customerId = (int) optional($this->user('customer'))->id;

        return [
            'name'         => [
                'required','string','max:200',
                Rule::unique('products', 'name')->where(fn ($q) => $q->where('customer_id', $customerId)),
            ],
            'price'        => ['nullable','numeric','min:0','max:999999999.99'],
            'description'  => ['sometimes'],
            'category_id'  => ['required','integer','exists:categories,id'],

            'images'       => ['required','array','min:1','max:5'],
            'images.*'     => ['required','image','mimes:jpg,jpeg,png,webp,avif','max:2048'],

            'primary_file_index' => ['sometimes','integer','min:0'],
            'make_primary'       => ['sometimes','boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'         => is_string($this->name) ? trim($this->name) : $this->name,
            'category_id'  => $this->integer('category_id'),
            'make_primary' => filter_var($this->input('make_primary', true), FILTER_VALIDATE_BOOL),
        ]);
    }
}
