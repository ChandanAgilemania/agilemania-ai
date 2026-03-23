<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Schema;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'role' => $this->role,
            'credits' => $this->credits,
            'avatar' => $this->avatar,
            'linkedin_url' => $this->linkedin_url,
            'provider' => $this->provider,
            'profile_status' => $this->profile?->status,
            'has_evaluation' => Schema::hasTable('evaluations') && $this->evaluations()->exists(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
