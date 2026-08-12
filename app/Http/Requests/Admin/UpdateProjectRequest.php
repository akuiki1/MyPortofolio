<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UpdateProjectRequest extends StoreProjectRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'slug' => [
                'nullable', 'string', 'alpha_dash', 'max:255',
                Rule::unique('projects', 'slug')->ignore($this->route('project')?->id),
            ],
            'remove_cover' => ['boolean'],
            'remove_gallery' => ['array'],
            'remove_gallery.*' => ['integer'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return array_replace(parent::payload(), [
            'remove_cover' => $this->boolean('remove_cover'),
            'remove_gallery' => $this->input('remove_gallery', []),
        ]);
    }
}
