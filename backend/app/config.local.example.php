<?php
// Shared hosting: copy this file to config.local.php and fill in your values.
// config.local.php is ignored by git — never commit real passwords.
return [
    'app_url'   => 'https://www.jalonsolarenergy.com',
    'debug'     => false,
    'app_key'   => 'put-a-long-random-string-here',   // also used for /install?key=
    'db_host'   => 'localhost',
    'db_port'   => 3306,
    'db_name'   => 'cpanel_jalon',
    'db_user'   => 'cpanel_jalon',
    'db_pass'   => 'your-db-password',
    'admin_email'    => 'admin@jalonsolarenergy.com',
    'admin_password' => 'choose-a-strong-password',
    'app_download_url' => '',                          // Play Store / APK link for the "Get app" page and WhatsApp
];
