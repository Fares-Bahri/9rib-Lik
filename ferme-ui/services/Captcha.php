<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

final class Captcha
{
    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    public static function isEnabled(): bool
    {
        return RECAPTCHA_SITE_KEY !== '' && RECAPTCHA_SECRET_KEY !== '';
    }

    public static function widget(): string
    {
        if (!self::isEnabled()) {
            return '';
        }
        return '<div class="captcha"><div class="g-recaptcha" data-sitekey="'
            . htmlspecialchars(RECAPTCHA_SITE_KEY, ENT_QUOTES, 'UTF-8')
            . '"></div></div>'
            . '<script src="https://www.google.com/recaptcha/api.js" async defer></script>';
    }

    public static function verify(?string $response, ?string $ip = null): bool
    {
        if (!self::isEnabled()) {
            return true;
        }
        $response = trim((string) $response);
        if ($response === '' || strlen($response) > 4096 || !function_exists('curl_init')) {
            return false;
        }

        $fields = ['secret' => RECAPTCHA_SECRET_KEY, 'response' => $response];
        if ($ip !== null && $ip !== '') {
            $fields['remoteip'] = $ip;
        }

        $ch = curl_init(self::VERIFY_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 8,
        ]);
        $body = curl_exec($ch);
        if ($body === false) {
            error_log('[Captcha] Erreur cURL : ' . curl_error($ch));
        }
        curl_close($ch);
        if ($body === false) {
            return false;
        }

        $data = json_decode((string) $body, true);
        return is_array($data) && ($data['success'] ?? false) === true;
    }
}
