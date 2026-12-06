<?php

return [

    // Overdue alerts are sent once a day, never before this hour (24h clock, app timezone).
    'overdue_hour' => (int) env('PUSH_OVERDUE_HOUR', 8),

    // Secret part of the link an outside timer opens to trigger overdue alerts. Empty = one is made from APP_KEY.
    'cron_token' => (string) env('PUSH_CRON_TOKEN', ''),

    // Contact shown to the push services. Empty = the app URL (if https).
    'subject' => (string) env('PUSH_SUBJECT', ''),
];
