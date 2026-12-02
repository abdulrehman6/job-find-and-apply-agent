<?php

namespace Database\Factories;

use App\Enums\JobStatus;
use App\Models\JobListing;
use App\Support\LinkHasher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobListing>
 */
class JobListingFactory extends Factory
{
    protected $model = JobListing::class;

    public function definition(): array
    {
        $link = 'https://example.com/jobs/'.$this->faker->unique()->uuid();

        return [
            'title' => 'AI Developer',
            'company' => 'Example Co',
            'location' => 'Dubai, UAE',
            'work_type' => 'hybrid',
            'description' => 'We are hiring a Laravel and Python developer with LangChain experience. Apply at jobs@example.com.',
            'job_link' => $link,
            'link_hash' => LinkHasher::hash($link),
            'apply_email' => 'jobs@example.com',
            'source' => 'jsearch',
            'posted_at' => now()->subHour(),
            'status' => JobStatus::New,
        ];
    }
}
