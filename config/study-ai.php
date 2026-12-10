<?php

return [
    'provider' => env('STUDY_AI_PROVIDER', 'openai'),
    'groq_key' => env('GROQ_API_KEY', ''),
    'groq_model' => env('GROQ_MODEL', 'openai/gpt-oss-20b'),
    'gemini_key' => env('GEMINI_API_KEY', ''),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-4-hydrogen'),
    'enabled' => env('STUDY_AI_ENABLED', false),
    'key' => env('OPENAI_API_KEY', ''),
    'model' => env('STUDY_AI_MODEL', 'gpt-6.1-terra'),
    'hourly_limit' => 10,
    'max_characters' => 20000,
];
