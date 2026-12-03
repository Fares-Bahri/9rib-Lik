<?php
declare(strict_types=1);

define('APP_DEBUG', true);

define('APP_NAME', '9rib Lik');

$secretsFile = __DIR__ . '/secrets.php';
$secrets = is_file($secretsFile) ? (array) require $secretsFile : [];

define('APP_URL', (string) ($secrets['app_url'] ?? ''));

define('BREVO_API_KEY', (string) ($secrets['brevo_api_key'] ?? ''));
define('MAIL_FROM_EMAIL', (string) ($secrets['mail_from_email'] ?? ''));
define('MAIL_FROM_NAME', (string) ($secrets['mail_from_name'] ?? APP_NAME));

define('RECAPTCHA_SITE_KEY', (string) ($secrets['recaptcha_site_key'] ?? ''));
define('RECAPTCHA_SECRET_KEY', (string) ($secrets['recaptcha_secret_key'] ?? ''));

unset($secretsFile, $secrets);
