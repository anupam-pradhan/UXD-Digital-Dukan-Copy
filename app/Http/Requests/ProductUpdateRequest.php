<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\ProductDetails;

class ProductUpdateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $customerId = (int) optional($this->user('customer'))->id;
        $productId  = (int) $this->route('id');

        return [
            // make update as strict as create
            'name'         => [
                'required','string','max:200',
                Rule::unique('products', 'name')
                    ->where(fn ($q) => $q->where('customer_id', $customerId))
                    ->ignore($productId),
            ],
            'price'        => ['nullable','numeric','min:0','max:999999999.99'],
            'description'  => ['sometimes','string'],
            'category_id'  => ['required','integer','exists:categories,id'],

            // new images
            'images'       => ['sometimes','array','max:4'],
            'images.*'     => ['file','image','mimes:jpg,jpeg,png,webp,avif','max:2048'],

            // deletions by DB id (preferred)
            'delete_ids'         => ['sometimes','array','max:50'],
            'delete_ids.*'       => ['integer','min:1'],

            // fallback deletions by public_id
            'delete_public_ids'   => ['sometimes','array','max:50'],
            'delete_public_ids.*' => ['string','max:512'],

            // set primary
            'primary_id'          => ['sometimes','integer','min:1'],
            'primary_public_id'   => ['sometimes','string','max:512'],
            'primary_file_index'  => ['sometimes','integer','min:0'],

            // reordering (existing only)
            'images_order_ids'    => ['sometimes','array','max:100'],
            'images_order_ids.*'  => ['integer','min:1'],
            'images_order'        => ['sometimes','array','max:100'],
            'images_order.*'      => ['string','max:512'],

            'make_primary'        => ['sometimes','boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active'    => filter_var($this->input('is_active', false), FILTER_VALIDATE_BOOL),
            'make_primary' => filter_var($this->input('make_primary', true), FILTER_VALIDATE_BOOL),
        ]);
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $productId = (int) $this->route('id');
            if (!$productId) return;

            $existingCount = (int) ProductDetails::where('product_id', $productId)->count();
            $deleteIdsCount = is_array($this->input('delete_ids')) ? count($this->input('delete_ids')) : 0;
            $deletePubsCount = is_array($this->input('delete_public_ids')) ? count($this->input('delete_public_ids')) : 0;
            $deleteCount = max($deleteIdsCount, $deletePubsCount);

            $newFiles = $this->file('images', []);
            $newCount = is_array($newFiles) ? count($newFiles) : 0;

            if (($existingCount - $deleteCount + $newCount) < 1) {
                $v->errors()->add('images', 'At least one image is required.');
            }
        });
    }
}
