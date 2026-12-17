<?php

return [
    /*
     * Firebase Cloud Messaging for the CRM and the installed PWA.
     *
     * Everything here is optional. When the project id or the service account file
     * is missing, the notification button stays hidden and nothing is sent, so the
     * CRM keeps working exactly as it does today.
     */

    'project_id' => env('FIREBASE_PROJECT_ID'),

    // Absolute path to the service account JSON from the Firebase console
    // (Project settings → Service accounts → Generate new private key).
    // Keep it out of public/: storage/app/firebase/service-account.json
    'credentials' => env('FIREBASE_CREDENTIALS'),

    // Web Push certificate key pair (Project settings → Cloud Messaging → Web Push certificates).
    'vapid_key' => env('FIREBASE_VAPID_KEY'),

    // The web app config the browser needs (Project settings → General → Your apps).
    'web' => [
        'apiKey' => env('FIREBASE_API_KEY'),
        'authDomain' => env('FIREBASE_AUTH_DOMAIN'),
        'projectId' => env('FIREBASE_PROJECT_ID'),
        'storageBucket' => env('FIREBASE_STORAGE_BUCKET'),
        'messagingSenderId' => env('FIREBASE_MESSAGING_SENDER_ID'),
        'appId' => env('FIREBASE_APP_ID'),
    ],
];
