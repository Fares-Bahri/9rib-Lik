<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

final class Mailer
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public static function isConfigured(): bool
    {
        return BREVO_API_KEY !== '' && MAIL_FROM_EMAIL !== '';
    }

    public static function send(string $toEmail, string $toName, string $subject, string $html, string $text): bool
    {
        if (!self::isConfigured()) {
            error_log('[Mailer] Brevo non configuré : renseigner config/secrets.php');
            return false;
        }
        if (!function_exists('curl_init')) {
            error_log('[Mailer] Extension cURL absente (activer extension=curl dans php.ini)');
            return false;
        }

        $payload = json_encode([
            'sender'      => ['name' => MAIL_FROM_NAME, 'email' => MAIL_FROM_EMAIL],
            'to'          => [['email' => $toEmail, 'name' => $toName !== '' ? $toName : $toEmail]],
            'subject'     => $subject,
            'htmlContent' => $html,
            'textContent' => $text,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => [
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . BREVO_API_KEY,
            ],
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            error_log('[Mailer] Erreur cURL : ' . $err);
            return false;
        }
        if ($code < 200 || $code >= 300) {
            error_log('[Mailer] Brevo a répondu HTTP ' . $code . ' : ' . $body);
            return false;
        }
        return true;
    }

    public static function sendPasswordReset(string $toEmail, string $prenom, string $link): bool
    {
        $h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $nom = $prenom !== '' ? $prenom : 'bonjour';
        $subject = 'Réinitialisation de votre mot de passe – ' . APP_NAME;

        $html = '<!DOCTYPE html><html lang="fr"><body style="margin:0;padding:24px;background:#f7f3ed;font-family:Arial,Helvetica,sans-serif;color:#123524">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center">'
            . '<table role="presentation" width="480" cellspacing="0" cellpadding="0" style="max-width:480px;background:#ffffff;border:1px solid #ece7de;border-radius:16px">'
            . '<tr><td style="padding:32px">'
            . '<h1 style="margin:0 0 16px;font-size:22px;color:#123524">Bonjour ' . $h($nom) . ',</h1>'
            . '<p style="margin:0 0 16px;line-height:1.6">Vous avez demandé à réinitialiser le mot de passe de votre compte ' . $h(APP_NAME) . '. '
            . 'Ce lien est valable <strong>1 heure</strong>.</p>'
            . '<p style="margin:24px 0;text-align:center"><a href="' . $h($link) . '" style="display:inline-block;background:#1f8a4f;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 28px;border-radius:30px">Choisir un nouveau mot de passe</a></p>'
            . '<p style="margin:0 0 8px;font-size:13px;color:#6b6f68">Le bouton ne fonctionne pas ? Copiez ce lien dans votre navigateur :</p>'
            . '<p style="margin:0 0 20px;font-size:13px;word-break:break-all"><a href="' . $h($link) . '" style="color:#1f8a4f">' . $h($link) . '</a></p>'
            . '<p style="margin:0;font-size:13px;color:#6b6f68">Si vous n\'êtes pas à l\'origine de cette demande, ignorez simplement cet email : votre mot de passe actuel reste inchangé.</p>'
            . '</td></tr></table></td></tr></table></body></html>';

        $text = "Bonjour $nom,\n\n"
            . "Pour choisir un nouveau mot de passe (lien valable 1 heure) :\n$link\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.\n";

        return self::send($toEmail, $prenom, $subject, $html, $text);
    }
}
