<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'alpha_dash', 'max:255', Rule::unique('projects', 'slug')],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:200000'],

            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:300'],

            'is_featured' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'order' => ['nullable', 'integer', 'min:0'],

            'categories' => ['array', 'max:5'],
            'categories.*' => ['string', 'max:60'],

            'tags' => ['array', 'max:15'],
            'tags.*' => ['string', 'max:60'],

            'embeds' => ['array', 'max:8'],
            'embeds.*.url' => ['nullable', 'url', 'max:2048'],
            'embeds.*.title' => ['nullable', 'string', 'max:120'],

            'cover' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,avif', 'max:5120'],
            'cover_alt' => ['nullable', 'string', 'max:160'],

            'gallery' => ['array', 'max:12'],
            'gallery.*' => ['image', 'mimes:jpeg,jpg,png,webp,avif', 'max:5120'],
        ];
    }

    /**
     * Validated data plus the uploaded files, with array keys always present so an
     * emptied multi-select actually clears the relation (FormData omits empty arrays).
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return array_replace(
            ['categories' => [], 'tags' => [], 'embeds' => []],
            $this->validated(),
            [
                'cover' => $this->file('cover'),
                'gallery' => $this->file('gallery', []),
            ],
        );
    }
}
