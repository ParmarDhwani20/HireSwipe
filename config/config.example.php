<?php
/**
 * HireSwipe settings.
 * Copy this file to config/config.php and change the values for your computer.
 * config/config.php is listed in .gitignore, so passwords never reach Git.
 */
return [
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,          // XAMPP default is 3306. Use the port phpMyAdmin shows.
        'name'     => 'hireswipe',
        'user'     => 'root',
        'password' => '',
    ],

    // Sign in with Google (requirement A7). Leave empty to keep it switched off.
    'google' => [
        'client_id'     => '',
        'client_secret' => '',
        // Must match the "Authorised redirect URI" in Google Cloud Console, e.g.
        // http://localhost/hireswipe/public/index.php?page=google-callback
        'redirect_uri'  => '',
    ],

    // Phase 1 shows the OTP on screen. Set to false once a real SMS service is added.
    'otp_test_mode' => true,

    'meeting_base_url' => 'https://meet.jit.si/',

    // Working assumption: the client has not confirmed the currency yet.
    'currency' => '₹',

    // Prices are "to be confirmed by the client". Put text such as "₹499" here later.
    'plan_prices' => ['monthly' => null, 'quarterly' => null, 'yearly' => null],

    'trial_days' => 14,
    'page_size'  => 10,
];
