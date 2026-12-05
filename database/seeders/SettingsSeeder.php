<?php

namespace Database\Seeders;

use App\Services\SettingsStore;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = app(SettingsStore::class);
        $defaults = [
            'min_score' => 70,
            'max_posting_age_weeks' => 0,
            'max_posting_age_days' => 7,
            'dry_run' => true,
            'run_time' => '08:00',
            'timezone' => 'Asia/Karachi',
            'notify_email' => (string) env('ADMIN_EMAIL', 'admin@example.com'),
            'sources' => [
                'jsearch' => true,
                'remotive' => true,
                'remoteok' => true,
                'wwr' => true,
                'adzuna' => true,
                'indeed' => true,
                'linkedin' => true,
            ],
            'queries' => [
                'AI developer Dubai',
                'AI engineer Abu Dhabi',
                'LLM engineer Riyadh',
                'Generative AI developer Saudi Arabia',
                'AI automation engineer Dubai',
                'n8n developer remote',
                'AI developer Lahore',
                'Full stack developer Lahore',
                'Backend developer Laravel Dubai',
                'Python backend developer remote',
            ],
        ];

        foreach ($defaults as $key => $value) {
            if ($settings->get($key) === null) {
                $settings->set($key, $value);
            }
        }

        $stored = $settings->get('sources', []);
        if (is_array($stored)) {
            $merged = $stored + $defaults['sources'];
            if ($merged !== $stored) {
                $settings->set('sources', $merged);
            }
        }
    }
}
