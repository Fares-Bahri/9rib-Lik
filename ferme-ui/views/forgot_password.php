<?php
ob_start();
$resetLink = $_SESSION['reset_link'] ?? null;
unset($_SESSION['reset_link']);
?>
<div class="container">
  <h1>Mot de passe oublié</h1>
  <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?>
  <?php if ($message = flash()): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
  <p>Indiquez l'adresse email de votre compte. Si elle est reconnue, un lien de réinitialisation valable 1 heure vous sera envoyé par email.</p>
  <form method="POST" action="index.php?action=forgot_password">
    <?= csrf_field() ?>
    <label for="email">Adresse email</label>
    <input type="email" id="email" name="email" required autocomplete="email">
    <?= Captcha::widget() ?>
    <button type="submit">Recevoir le lien</button>
  </form>
  <?php if (defined('APP_DEBUG') && APP_DEBUG && $resetLink): ?>
    <div class="alert alert-success" style="margin-top:18px">
      <div><strong>Mode local :</strong> l'email n'a pas pu être envoyé (voir config/secrets.php et le journal d'erreurs PHP). Utilisez ce lien pour réinitialiser le mot de passe.</div>
      <div style="margin-top:6px;overflow-wrap:anywhere"><a href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a></div>
    </div>
  <?php endif; ?>
  <div class="switch-link"><a href="index.php?action=login">Retour à la connexion</a></div>
</div>
<?php $content = ob_get_clean(); $title = 'Mot de passe oublié - 9rib Lik'; require __DIR__ . '/layout.php'; ?>
