<?php

ob_start();
?>
<div class="container">
  <h1>Connexion</h1>
  <?php if (!empty($errors)): ?>
    <div class="alert alert-error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
  <?php endif; ?>
  <?php if (!empty($_GET['registered'])): ?>
    <div class="alert alert-success">Compte créé avec succès, vous pouvez vous connecter.</div>
  <?php endif; ?>
  <?php if ($message = flash()): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
  <form method="POST" action="index.php?action=login">
    <?= csrf_field() ?>
    <label for="email">Adresse email</label>
    <input type="email" id="email" name="email" required autocomplete="email">
    <label for="password">Mot de passe</label>
    <input type="password" id="password" name="password" required autocomplete="current-password">
    <div class="switch-link"><a href="index.php?action=forgot_password">Mot de passe oublié ?</a></div>
    <?= Captcha::widget() ?>
    <button type="submit">Se connecter</button>
  </form>
  <?php if (!empty($faceDisponible)): ?>
    <section class="face-panel" data-face data-mode="login" data-csrf="<?= e(AuthController::getCsrfToken()) ?>" data-enrolled="1">
      <h2>Connexion par visage</h2>
      <p>Option de confort : utilisez la caméra de cet appareil au lieu du mot de passe.</p>
      <div class="face-video" data-face-video-wrap hidden>
        <video data-face-video autoplay muted playsinline></video>
      </div>
      <div class="face-actions">
        <button type="button" data-face-start>Se connecter avec mon visage</button>
        <button type="button" class="btn-secondaire" data-face-stop hidden>Arrêter la caméra</button>
      </div>
      <p class="face-status" data-face-status aria-live="polite"></p>
      <small>Votre image n'est jamais envoyée ni conservée : seul un descripteur mathématique reste sur le serveur. Le mot de passe fonctionne toujours.</small>
    </section>
  <?php endif; ?>
  <div class="switch-link">Vous n'avez pas de compte ? <a href="index.php?action=register">Créer un compte</a></div>
</div>
<?php
$content = ob_get_clean();
$title = 'Connexion - 9rib Lik';
if (!empty($faceDisponible)) {
    $extraCss = ['assets/css/face.css'];
    $extraJs = ['assets/js/face-api.min.js', 'assets/js/face.js'];
}
require __DIR__ . '/layout.php';
