<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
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
            'min_score' => ['required', 'integer', 'min:0', 'max:100'],
            'dry_run' => ['nullable', 'boolean'],
            'run_time' => ['required', 'date_format:H:i'],
            'timezone' => ['required', 'string', 'max:80'],
            'notify_email' => ['required', 'email'],
            'queries' => ['required', 'string', 'max:5000'],
            'sources' => ['nullable', 'array'],
            'sources.*' => ['boolean'],
        ];
    }
}
