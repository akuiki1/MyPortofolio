<?php

namespace App\Http\Requests;

use App\Rules\Recaptcha;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'min:20', 'max:5000'],

            // Honeypot: hidden from real users, irresistible to naive bots.
            'website' => ['nullable', 'prohibited'],

            'recaptcha_token' => config('portfolio.contact.recaptcha.enabled')
                ? ['required', 'string', new Recaptcha]
                : ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'website.prohibited' => __('portfolio.contact.errors.spam'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // Cheap link-spam heuristic; the rate limiter handles volume.
            if (substr_count(strtolower((string) $this->input('message')), 'http') > 3) {
                $validator->errors()->add('message', __('portfolio.contact.errors.spam'));
            }
        });
    }
}
