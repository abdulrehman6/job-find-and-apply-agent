<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\JobListing;
use App\Models\Profile;
use RuntimeException;

class JobMatchPrompt
{
    public function render(Profile $profile, JobListing $listing): string
    {
        $path = resource_path('prompts/job_match_v1.md');
        $template = file_get_contents($path);
        if ($template === false) {
            throw new RuntimeException('Match prompt file is missing.');
        }

        $job = [
            'title' => $listing->title,
            'company' => $listing->company,
            'location' => $listing->location,
            'work_type' => $listing->work_type,
            'description' => $listing->description,
            'apply_email_present' => $listing->apply_email !== null && $listing->apply_email !== '',
        ];

        return str_replace(
            ['{{TODAY}}', '{{PROFILE_JSON}}', '{{JOB_JSON}}'],
            [
                now()->toDateString(),
                json_encode($profile->toPromptArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
                json_encode($job, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            ],
            $template,
        );
    }
}
