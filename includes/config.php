<?php
// includes/config.php
// Edit these settings to match your environment
return [
'db_host' => '127.0.0.1',
'db_name' => 'site_reports',
'db_user' => 'root',
'db_pass' => 'password', // set your MySQL password
'upload_dir' => __DIR__ . '/../uploads/',
'upload_url' => '/uploads/', // used to build file URLs (adjust if running in subfolder)
];
