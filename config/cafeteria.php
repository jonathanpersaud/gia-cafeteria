<?php

return [
    // Shown in the app and on emails.
    'school_name' => env('CAFETERIA_SCHOOL_NAME', 'Georgetown International Academy'),

    // Currency label; amounts are stored as whole Guyana dollars.
    'currency' => env('CAFETERIA_CURRENCY', 'G$'),

    // School-wide low-balance alert level (can be overridden per family or student).
    'low_balance_alert' => (int) env('CAFETERIA_LOW_BALANCE_ALERT', 3000),

    // Generic sender and the provider's daily sending limit, used to batch weekly summaries.
    'mail_daily_limit' => (int) env('CAFETERIA_MAIL_DAILY_LIMIT', 100),

    // Emails kept free each day for receipts and alerts; weekly summaries use the rest.
    'mail_reserve' => (int) env('CAFETERIA_MAIL_RESERVE', 30),

    // Send each family a weekly summary (Mondays onwards, batched by surname).
    'weekly_summaries' => (bool) env('CAFETERIA_WEEKLY_SUMMARIES', true),

    // Private disk for student photos. Use an object-storage disk on Laravel Cloud.
    'photo_disk' => env('PHOTO_DISK', 'local'),

    // Prefix for student barcode IDs, e.g. GIA-1017.
    'student_code_prefix' => env('CAFETERIA_STUDENT_CODE_PREFIX', 'GIA-'),

    // Classes offered in the Add / Edit student dropdown (as in the prototype).
    'classes' => ['Nursery', 'Kindergarten', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6', 'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12'],

    // Weekly summary: first send day (1 = Monday … 7 = Sunday) and time. Sending continues
    // each following day at the same time until every family has had it (daily email limit).
    'weekly_day' => (int) env('CAFETERIA_WEEKLY_DAY', 1),
    'weekly_time' => env('CAFETERIA_WEEKLY_TIME', '06:30'),
];
