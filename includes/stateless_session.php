<?php
/**
 * Sesi tanpa penyimpanan server untuk runtime Vercel.
 *
 * Di Vercel setiap request bisa dilayani instance function yang berbeda,
 * sehingga berkas sesi PHP di /tmp tidak bisa diandalkan (login/CSRF gagal
 * dan API mengembalikan 302 ke halaman login). Sesi di sini disimpan di
 * cookie yang ditandatangani HMAC, jadi autentikasi dan CSRF tetap konsisten
 * di instance mana pun tanpa mengubah kode pemakaian $_SESSION.
 */

function wtj_stateless_cookie_name()
{
    return 'wtj_session';
}

function wtj_stateless_secret()
{
    $secret = getenv('APP_KEY');
    if ($secret === false || $secret === '') {
        $secret = 'warung-taman-joni-vercel-session-v1|' . APP_NAME;
    }
    return hash('sha256', (string) $secret, true);
}

function wtj_stateless_b64url_encode($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function wtj_stateless_b64url_decode($data)
{
    $data = (string) $data;
    $padded = str_pad($data, (int) (ceil(strlen($data) / 4) * 4), '=', STR_PAD_RIGHT);
    $decoded = base64_decode(strtr($padded, '-_', '+/'), true);
    return $decoded === false ? '' : $decoded;
}

function wtj_stateless_session_encode(array $data, $secret)
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        $json = '{}';
    }
    $payload = wtj_stateless_b64url_encode($json);
    $signature = hash_hmac('sha256', $payload, $secret);
    return $payload . '.' . $signature;
}

function wtj_stateless_session_decode($cookie, $secret)
{
    $parts = explode('.', (string) $cookie, 2);
    if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
        return array();
    }
    $expected = hash_hmac('sha256', $parts[0], $secret);
    if (!hash_equals($expected, $parts[1])) {
        return array();
    }
    $json = wtj_stateless_b64url_decode($parts[0]);
    if ($json === '') {
        return array();
    }
    $data = json_decode($json, true);
    return is_array($data) ? $data : array();
}

function wtj_stateless_session_is_https()
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

function wtj_stateless_session_boot()
{
    $cookieName = wtj_stateless_cookie_name();
    $secret = wtj_stateless_secret();

    $rawCookie = isset($_COOKIE[$cookieName]) ? (string) $_COOKIE[$cookieName] : '';
    $_SESSION = wtj_stateless_session_decode($rawCookie, $secret);

    // Tahan output agar cookie sesi tetap bisa dikirim saat shutdown.
    $baseOutputLevel = ob_get_level();
    ob_start();

    register_shutdown_function(function () use ($cookieName, $secret, $rawCookie, $baseOutputLevel) {
        if (!headers_sent()) {
            $options = array(
                'path' => '/',
                'secure' => wtj_stateless_session_is_https(),
                'httponly' => true,
                'samesite' => 'Lax',
            );
            if (!empty($_SESSION)) {
                $value = wtj_stateless_session_encode($_SESSION, $secret);
                if ($value !== $rawCookie) {
                    setcookie($cookieName, $value, $options);
                }
            } elseif ($rawCookie !== '') {
                setcookie($cookieName, '', array_merge($options, array('expires' => time() - 42000)));
            }
        }

        while (ob_get_level() > $baseOutputLevel) {
            ob_end_flush();
        }
    });
}
