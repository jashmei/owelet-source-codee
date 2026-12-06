<?php

/*
 | Claude handoff settings. None of these are secrets - API keys live (encrypted) in the claude_accounts table,
 | never in .env or config.
 */
return [

    'api_base'    => env('CLAUDE_API_BASE', 'https://api.anthropic.com'),
    'api_version' => env('CLAUDE_API_VERSION', '2023-06-01'),
    'model'       => env('CLAUDE_MODEL', 'claude-sonnet-5-5'),
    'max_tokens'  => (int) env('CLAUDE_MAX_TOKENS', 1024),
    'timeout'     => (int) env('CLAUDE_TIMEOUT', 30),

    // An account becomes NEAR_LIMIT (and a handoff ZIP is queued once) when used tokens reach this % of its quota.
    'near_limit_percent' => (int) env('CLAUDE_NEAR_LIMIT_PERCENT', 90),

    // Import limits (the PHP upload_max_filesize / post_max_size on the server must be at least this big too).
    'import_max_kb' => (int) env('CLAUDE_IMPORT_MAX_KB', 10240),

];
