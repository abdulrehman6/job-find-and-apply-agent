<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\PostingAge;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'max_posting_age_weeks' => ['required', 'integer', 'min:0', 'max:'.PostingAge::MAX_WEEKS],
            'max_posting_age_days' => ['required', 'integer', 'min:0', 'max:'.PostingAge::MAX_DAYS],
            'dry_run' => ['nullable', 'boolean'],
            'run_time' => ['required', 'date_format:H:i'],
            'timezone' => ['required', 'string', 'max:80'],
            'notify_email' => ['required', 'email'],
            'queries' => ['required', 'string', 'max:5000'],
            'sources' => ['nullable', 'array'],
            'sources.*' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $total = PostingAge::totalDays(
                (int) $this->input('max_posting_age_weeks'),
                (int) $this->input('max_posting_age_days'),
            );
            if ($total < 1) {
                $validator->errors()->add('max_posting_age_days', 'Enter at least 1 day, or at least 1 week.');
            }
        });
    }
}
