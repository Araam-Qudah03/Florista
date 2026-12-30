<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | Google Maps for the address at checkout. Two keys, because the first one is visible to every visitor:
    | browser_key: the map and the address search (Maps JavaScript API, Places API New), limited to the site's addresses.
    | server_key: the driving distance that sets the delivery fee (Routes API), never sent to the browser.
    | Without both, there is no map (local builds then show the demo distance slider).
    */
    'google_maps' => [
        'browser_key' => env('GOOGLE_MAPS_BROWSER_KEY'),
        'server_key' => env('GOOGLE_MAPS_SERVER_KEY'),
    ],

    /*
    | Firebase Cloud Messaging (HTTP v1) for the dashboard app's pushes. FIREBASE_CREDENTIALS is the path of the
    | service-account JSON from the Firebase console (kept out of the project folder and out of git). Empty: pushes are off.
    */
    'fcm' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'android_channel' => 'florista_orders',
        'sound' => 'florista_alarm',
        // Bookings, reviews and messages: the phone's usual message sound, not the orders' alarm
        'quiet_channel' => 'florista_updates',
    ],

];
