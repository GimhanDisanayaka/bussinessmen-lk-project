<?php
// Google OAuth 2.0 (Authorization Code Flow) helpers using PHP cURL only.

function google_oauth_config(): array {
    $file = __DIR__ . '/../config/secrets.php';
    $secrets = is_file($file) ? require $file : [];
    $google = is_array($secrets) && isset($secrets['google']) && is_array($secrets['google'])
        ? $secrets['google']
        : [];

    return [
        'client_id' => trim((string)($google['client_id'] ?? '')),
        'client_secret' => trim((string)($google['client_secret'] ?? '')),
        'redirect_uri' => trim((string)($google['redirect_uri'] ?? '')),
    ];
}

function google_oauth_is_configured(array $cfg): bool {
    return $cfg['client_id'] !== ''
        && $cfg['client_secret'] !== ''
        && $cfg['redirect_uri'] !== ''
        && !str_contains($cfg['client_id'], 'YOUR_GOOGLE_CLIENT_ID')
        && !str_contains($cfg['client_secret'], 'YOUR_GOOGLE_CLIENT_SECRET');
}

function google_build_auth_url(array $cfg, string $state, string $nonce): string {
    $params = [
        'client_id' => $cfg['client_id'],
        'redirect_uri' => $cfg['redirect_uri'],
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'nonce' => $nonce,
        'access_type' => 'online',
        'prompt' => 'select_account',
    ];
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

function google_exchange_code(array $cfg, string $code): ?array {
    $ch = curl_init('https://oauth2.googleapis.com/token');
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'code' => $code,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $cfg['redirect_uri'],
            'grant_type' => 'authorization_code',
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_TIMEOUT => 15,
    ]);

    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($body === false || $status !== 200) {
        error_log('Google token exchange failed (HTTP ' . $status . '): ' . $curlErr);
        return null;
    }

    $data = json_decode($body, true);
    return is_array($data) ? $data : null;
}

function google_verify_id_token(string $idToken, string $expectedClientId, string $expectedNonce): ?array {
    if ($idToken === '') {
        return null;
    }

    $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken);
    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_TIMEOUT => 15,
    ]);

    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($body === false || $status !== 200) {
        error_log('Google tokeninfo failed (HTTP ' . $status . '): ' . $curlErr);
        return null;
    }

    $claims = json_decode($body, true);
    if (!is_array($claims)) {
        return null;
    }

    $iss = (string)($claims['iss'] ?? '');
    if (!in_array($iss, ['https://accounts.google.com', 'accounts.google.com'], true)) {
        return null;
    }

    $aud = (string)($claims['aud'] ?? '');
    if ($aud === '' || !hash_equals($expectedClientId, $aud)) {
        return null;
    }

    $exp = $claims['exp'] ?? null;
    if (!is_numeric($exp) || (int)$exp <= time()) {
        return null;
    }

    $emailVerified = $claims['email_verified'] ?? false;
    if ($emailVerified !== true && $emailVerified !== 'true') {
        return null;
    }

    $nonce = (string)($claims['nonce'] ?? '');
    if ($expectedNonce === '' || $nonce === '' || !hash_equals($expectedNonce, $nonce)) {
        return null;
    }

    $email = strtolower(trim((string)($claims['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        return null;
    }

    $sub = trim((string)($claims['sub'] ?? ''));
    if ($sub === '' || strlen($sub) > 255) {
        return null;
    }

    $name = trim((string)($claims['name'] ?? ''));
    if ($name === '') {
        $name = strstr($email, '@', true) ?: 'User';
    }
    $name = mb_substr($name, 0, 100);

    return [
        'sub' => $sub,
        'email' => $email,
        'name' => $name,
    ];
}

function google_button_icon(): string {
    return '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24">'
        . '<path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.2-1.5 3.6-5.5 3.6-3.3 0-6-2.7-6-6.1s2.7-6.1 6-6.1c1.9 0 3.1.8 3.9 1.5l2.6-2.5C16.8 2.9 14.6 2 12 2 6.5 2 2 6.5 2 12s4.5 10 10 10c5.8 0 9.6-4.1 9.6-9.8 0-.7-.1-1.2-.2-1.7H12z"/>'
        . '<path fill="#34A853" d="M3.2 7.3l3.2 2.4C7.3 7.7 9.5 6 12 6c1.9 0 3.1.8 3.9 1.5l2.6-2.5C16.8 2.9 14.6 2 12 2 8.1 2 4.8 4.2 3.2 7.3z"/>'
        . '<path fill="#FBBC05" d="M12 22c2.6 0 4.8-.9 6.4-2.4l-3-2.5c-.8.6-1.9 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1l-3.2 2.5C4.8 19.7 8.1 22 12 22z"/>'
        . '<path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.2-.2-1.7H12v3.9h5.5c-.3 1.4-1.1 2.5-2.1 3.2l3 2.5c1.8-1.6 3.2-4.2 3.2-7.9z"/>'
        . '</svg>';
}
