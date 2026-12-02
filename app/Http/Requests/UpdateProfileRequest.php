<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'headline' => ['required', 'string', 'max:160'],
            'location' => ['required', 'string', 'max:160'],
            'years_experience' => ['required', 'integer', 'min:0', 'max:40'],
            'skills' => ['required', 'string', 'max:5000'],
            'target_titles' => ['required', 'string', 'max:2000'],
            'target_locations' => ['required', 'string', 'max:2000'],
            'projects' => ['nullable', 'string', 'max:8000'],
            'min_match_score' => ['required', 'integer', 'min:0', 'max:100'],
            'deal_breakers' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
