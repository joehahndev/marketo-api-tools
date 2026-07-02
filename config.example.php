<?php

/**
 * Marketo REST API configuration.
 *
 * Copy this file to config.php and fill in your instance values.
 * config.php is git-ignored — never commit real credentials.
 *
 * Find these in Marketo: Admin → Integration → Web Services (REST endpoint)
 * and Admin → Integration → LaunchPoint (client ID/secret for your API service).
 */
return [
    // Your Marketo REST instance, e.g. https://123-ABC-456.mktorest.com
    'host' => 'https://XXX-XXX-XXX.mktorest.com',

    // LaunchPoint custom service credentials
    'client_id' => 'YOUR_CLIENT_ID',
    'client_secret' => 'YOUR_CLIENT_SECRET',

    // Where send-samples.php delivers test sends
    'sample_recipient' => 'you@example.org',
];
