<?php
// Copy this file to config/secrets.php and fill in your own credentials.
// Never commit config/secrets.php to Git.

return [
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls', // 'tls' (port 587) or 'ssl' (port 465)
        'username' => 'your-gmail@gmail.com',
        'password' => 'your-16-char-app-password',
        'from_email' => 'your-gmail@gmail.com',
        'from_name' => 'Bussinessmen.lk',
    ],
    'google' => [
        'client_id' => 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com',
        'client_secret' => 'YOUR_GOOGLE_CLIENT_SECRET',
        'redirect_uri' => 'http://localhost/bussinessmen/google_callback.php',
    ],
];
