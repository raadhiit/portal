<?php

return [
    // Non-default admin panel path (contract section 6).
    'admin_path' => env('ADMIN_PATH', 'change-me'),
    'local_superadmin_password' => env('LOCAL_SUPERADMIN_PASSWORD'),

    // Home page cache lifetime in minutes (contract section 7).
    'home_cache_minutes' => 5,
];
