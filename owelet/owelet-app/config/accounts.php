<?php

return [

    'require_approval' => filter_var(env('ACCOUNT_REQUIRE_APPROVAL', false), FILTER_VALIDATE_BOOLEAN),

    'admin_emails' => array_values(array_filter(array_map(
        fn ($e) => strtolower(trim($e)),
        explode(',', (string) env('ADMIN_EMAILS', ''))
    ))),

    // Optional: only let these email domains sign up (e.g. mycompany.com). Empty = any Google account.
    'allowed_domains' => array_values(array_filter(array_map(
        fn ($d) => strtolower(trim($d)),
        explode(',', (string) env('ALLOWED_EMAIL_DOMAINS', ''))
    ))),

    // Keep the old username + password form on the login page (needed until the original owner connects Google).
    'password_login' => filter_var(env('ALLOW_PASSWORD_LOGIN', true), FILTER_VALIDATE_BOOLEAN),
];
