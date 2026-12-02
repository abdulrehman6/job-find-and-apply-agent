<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProfileSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->where('email', env('ADMIN_EMAIL', 'admin@example.com'))->first();
        if ($user === null) {
            return;
        }

        Profile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'full_name' => 'Abdul Rehman',
                'headline' => 'AI Developer',
                'location' => 'Lahore, Pakistan',
                'years_experience' => 2,
                'skills' => [
                    'LangChain', 'LangGraph', 'RAG', 'ChromaDB', 'MCP', 'n8n', 'Groq', 'Gemini', 'Ollama',
                    'Python', 'FastAPI', 'PHP', 'Laravel', 'CodeIgniter', 'React.js', 'JavaScript',
                    'MySQL', 'PostgreSQL', 'Redis', 'AWS', 'Docker', 'GitHub Actions', 'WordPress', 'Pytest', 'PHPUnit',
                ],
                'target_titles' => [
                    'AI Developer', 'AI Engineer', 'LLM Engineer', 'Generative AI Developer',
                    'AI Automation Engineer', 'n8n Developer', 'Full Stack Developer', 'Backend Developer',
                ],
                'target_locations' => [
                    'Saudi Arabia', 'UAE', 'Lahore (on-site/hybrid)', 'Remote (only if open to Pakistan)',
                ],
                'projects' => [
                    [
                        'name' => 'AI customer support agent',
                        'stack' => 'FastAPI, LangChain, Groq',
                        'summary' => 'A support agent that answers customer questions from retrieved knowledge.',
                    ],
                    [
                        'name' => 'n8n blog publishing pipeline',
                        'stack' => 'Gemini, WordPress API',
                        'summary' => 'An automation that drafts and publishes blog posts.',
                    ],
                    [
                        'name' => 'LangGraph multi-agent assistant',
                        'stack' => 'Ollama, ChromaDB',
                        'summary' => 'A multi-agent assistant with retrieval over a local vector store.',
                    ],
                ],
                'min_match_score' => 70,
                'deal_breakers' => [
                    'unpaid or commission-only',
                    'US or EU resident-only remote',
                    'mandatory Arabic',
                    'roles needing 6+ years',
                    'non-technical roles',
                    'suspicious postings',
                ],
            ],
        );
    }
}
