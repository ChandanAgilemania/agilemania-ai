<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parsed_name' => ['sometimes', 'string', 'max:255'],
            'parsed_age' => ['nullable', 'string', 'max:10'],
            'parsed_phone' => ['nullable', 'string', 'max:50'],
            'parsed_mobile_country_code' => ['nullable', 'string', 'max:10'],
            'parsed_email' => ['nullable', 'email', 'max:255'],
            'parsed_experience_years' => ['nullable', 'integer', 'min:0'],
            'parsed_qualification' => ['nullable', 'string', 'max:500'],
            'parsed_institute' => ['nullable', 'string', 'max:500'],
            'parsed_job_title' => ['nullable', 'string', 'max:255'],
            'parsed_certifications' => ['nullable', 'array'],
            'parsed_certifications.*' => ['string', 'max:255'],
            'focus_area' => ['nullable', 'string', 'max:255'],
            'target_role' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
