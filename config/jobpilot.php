<?php

return [

    /*
    |--------------------------------------------------------------------------
    | LLM provider
    |--------------------------------------------------------------------------
    |
    | Primary provider is used first. The other configured provider is the
    | fallback after a failed call or two invalid JSON responses.
    |
    */

    'ai_provider' => env('AI_PROVIDER', 'gemini'),

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models',
    ],

    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
        'endpoint' => 'https://api.groq.com/openai/v1/chat/completions',
    ],

    'temperature' => 0.2,
    'prompt_version' => 'job_match_v1',
    'http_timeout' => 20,

    /*
    | Cost figures are estimates in USD per 1M tokens. They are used only
    | for the ai_calls ledger. Update them when a provider changes pricing.
    */
    'rates' => [
        'gemini' => ['input' => 0.15, 'output' => 0.60],
        'groq' => ['input' => 0.59, 'output' => 0.79],
    ],

    'sources' => [
        'jsearch' => [
            'key' => env('JSEARCH_API_KEY'),
            'host' => env('JSEARCH_API_HOST', 'jsearch.p.rapidapi.com'),
        ],
        'adzuna' => [
            'app_id' => env('ADZUNA_APP_ID'),
            'app_key' => env('ADZUNA_APP_KEY'),
            'countries' => array_values(array_filter(array_map(
                'trim',
                explode(',', (string) env('ADZUNA_COUNTRIES', 'ae,sa'))
            ))),
        ],
        'remotive' => [
            'endpoint' => 'https://remotive.com/api/remote-jobs',
        ],
        'remoteok' => [
            'endpoint' => 'https://remoteok.com/api',
        ],
        'wwr' => [
            'endpoint' => 'https://weworkremotely.com/categories/remote-programming-jobs.rss',
        ],
    ],

    'max_posting_age_days' => 7,
    'approval_hours' => 48,
    'description_limit' => 3000,
    'batch_size' => 5,
    'cv_max_kb' => 2048,

];
