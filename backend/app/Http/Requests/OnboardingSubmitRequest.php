<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OnboardingSubmitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'focus_area' => ['required', 'string', 'max:255'],
            'cv_file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'linkedin_url' => [
                'required',
                'url',
                'regex:/^https?:\/\/(www\.)?linkedin\.com\/in\/[\w-]+\/?$/',
                'unique:user_profiles,linkedin_url' . ($userId ? ',' . $userId . ',user_id' : ''),
            ],
            'target_role' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'cv_file.required' => 'Please upload your CV.',
            'cv_file.mimes' => 'CV must be a PDF, DOC, or DOCX file.',
            'cv_file.max' => 'CV file size must not exceed 10MB.',
            'linkedin_url.required' => 'LinkedIn profile URL is required.',
            'linkedin_url.regex' => 'Please enter a valid LinkedIn profile URL (e.g., https://linkedin.com/in/your-profile).',
            'linkedin_url.unique' => 'This LinkedIn profile is already associated with another account.',
            'focus_area.required' => 'Please select a focus area.',
            'target_role.required' => 'Please enter your target role.',
            'location.required' => 'Please select your location.',
        ];
    }
}
