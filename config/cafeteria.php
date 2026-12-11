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

    // Private disk for student photos. Use an object-storage disk on Laravel Cloud.
    'photo_disk' => env('PHOTO_DISK', 'local'),

    // Prefix for student barcode IDs, e.g. GIA-1017.
    'student_code_prefix' => env('CAFETERIA_STUDENT_CODE_PREFIX', 'GIA-'),
];
