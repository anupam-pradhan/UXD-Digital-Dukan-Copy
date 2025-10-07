<?php
// app/Http/Requests/BannerManageRequest.php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;

class BannerManageRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Optional: restrict to authenticated customers
        // return (bool) $this->user('customer');
        return true;
    }

    /**
     * Normalize legacy keys into `files[]` before validation:
     * - if `image` present, move it to `files[]`
     * - if `images[]` present and `files[]` absent, move them to `files[]`
     */
    protected function prepareForValidation(): void
    {
        // If a single "image" file is provided, wrap into files[]
        if ($this->hasFile('image')) {
            $files = (array) $this->file('files', []);
            $files[] = $this->file('image');
            // Replace the 'files' bag; request()->file('files') will work
            $this->files->set('files', $files);
        }

        // If "images[]" provided and "files[]" not set, copy them
        if (!$this->hasFile('files') && is_array($this->file('images'))) {
            $this->files->set('files', $this->file('images'));
        }
    }

    public function rules(): array
    {
        return [
            // New uploads
            'files'      => ['sometimes','array','min:1'],
            'files.*'    => ['file','image','mimes:jpg,jpeg,png,webp,avif','max:2048'], // 2 MB per file

            // Deletions
            'deleted_ids'   => ['sometimes','array'],
            'deleted_ids.*' => ['integer','min:1'],

            // Optional flags
            'optimize'   => ['sometimes','boolean'],

            // Legacy inputs (kept for compatibility; not required)
            'image'      => ['sometimes','file','image','mimes:jpg,jpeg,png,webp,avif','max:2048'],
            'images'     => ['sometimes','array','min:1'],
            'images.*'   => ['file','image','mimes:jpg,jpeg,png,webp,avif','max:2048'],
        ];
    }

    /**
     * Require at least one of: files[] or deleted_ids[]
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $hasFiles = is_array($this->file('files')) && count($this->file('files')) > 0;
            $hasDeleted = is_array($this->input('deleted_ids')) && count($this->input('deleted_ids')) > 0;

            if (! $hasFiles && ! $hasDeleted) {
                $v->errors()->add('files', 'Provide at least one of: "files[]" (uploads) or "deleted_ids[]".');
                $v->errors()->add('deleted_ids', 'Provide at least one of: "files[]" (uploads) or "deleted_ids[]".');
            }
        });
    }

    public function messages(): array
    {
        return [
            'files.min'      => 'Please select at least one banner image.',
            'files.*.max'    => 'Each banner image must be 2 MB or smaller.',
            'image.max'      => 'Each banner image must be 2 MB or smaller.',
            'images.*.max'   => 'Each banner image must be 2 MB or smaller.',
        ];
    }
}
