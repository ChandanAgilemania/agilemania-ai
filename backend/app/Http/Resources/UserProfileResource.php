<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'linkedin_url' => $this->linkedin_url,
            'cv_path' => $this->cv_path,
            'photo_path' => $this->photo_path,
            'focus_area' => $this->focus_area,
            'target_role' => $this->target_role,
            'location' => $this->location,
            'parsed_name' => $this->parsed_name,
            'parsed_age' => $this->parsed_age,
            'parsed_phone' => $this->parsed_phone,
            'parsed_mobile_country_code' => $this->parsed_mobile_country_code,
            'parsed_email' => $this->parsed_email,
            'parsed_experience_years' => $this->parsed_experience_years,
            'parsed_qualification' => $this->parsed_qualification,
            'parsed_institute' => $this->parsed_institute,
            'parsed_job_title' => $this->parsed_job_title,
            'parsed_certifications' => $this->parsed_certifications,
            'status' => $this->status,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
