<?php
/**
 * SOAMS Cloud Hosting Database Credentials Template
 *
 * INSTRUCTIONS FOR CLOUD DEPLOYMENT (InfinityFree, AlwaysData, etc.):
 * 1. Copy/Rename this file to: app/config.local.php
 * 2. Replace the values below with the MySQL Hostname, Database Name,
 *    Username, and Password from your hosting control panel.
 * 3. Keep this file private (never commit app/config.local.php to public GitHub).
 */

return [
    'db' => [
        'host'     => 'sqlXXX.infinityfree.com', // Replace with your cloud MySQL Hostname
        'port'     => 3306,
        'database' => 'if0_XXXXXXXX_soams',      // Replace with your cloud Database Name
        'username' => 'if0_XXXXXXXX',            // Replace with your cloud MySQL Username
        'password' => 'YOUR_HOSTING_PASSWORD',   // Replace with your cloud MySQL Password
    ],
];
