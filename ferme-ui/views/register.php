<?php

ob_start();
$old = $old ?? [];
$typeVal = (string) ($old['type_user'] ?? 'consommateur');
if (!isset(AuthController::TYPES[$typeVal])) {
    $typeVal = 'consommateur';
}
?>
<div class="container">
  <h1>Créer un compte</h1>
  <?php if (!empty($errors)): ?>
    <div class="alert alert-error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
  <?php endif; ?>
  <form method="POST" action="index.php?action=register">
    <?= csrf_field() ?>

    <p class="section-titre">Je suis un…</p>
    <div class="choix-type">
      <label class="type-option">
        <input type="radio" name="type_user" value="consommateur" <?= $typeVal === 'consommateur' ? 'checked' : '' ?>>
        <span class="type-puce" aria-hidden="true"></span>
        <span><strong>Consommateur</strong><small>J'achète des produits frais auprès des fermes.</small></span>
      </label>
      <label class="type-option">
        <input type="radio" name="type_user" value="producteur" <?= $typeVal === 'producteur' ? 'checked' : '' ?>>
        <span class="type-puce" aria-hidden="true"></span>
        <span><strong>Producteur</strong><small>Je vends les produits de mon exploitation.</small></span>
      </label>
    </div>

    <label for="prenom">Prénom</label>
    <input type="text" id="prenom" name="prenom" required minlength="2" maxlength="50" value="<?= e($old['prenom'] ?? '') ?>">
    <label for="nom">Nom</label>
    <input type="text" id="nom" name="nom" required minlength="2" maxlength="50" value="<?= e($old['nom'] ?? '') ?>">
    <label for="email">Adresse email</label>
    <input type="email" id="email" name="email" required value="<?= e($old['email'] ?? '') ?>">
    <label for="password">Mot de passe (8 à 72 caractères)</label>
    <input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
    <small class="hint">Au moins une lettre et un chiffre.</small>
    <label for="password_confirm">Confirmer le mot de passe</label>
    <input type="password" id="password_confirm" name="password_confirm" required minlength="8" maxlength="72" autocomplete="new-password">
    <?= Captcha::widget() ?>
    <button type="submit">Créer mon compte</button>
  </form>
  <div class="switch-link">Vous avez déjà un compte ? <a href="index.php?action=login">Se connecter</a></div>
</div>
<?php
$content = ob_get_clean();
$title = 'Inscription - 9rib Lik';
$extraCss = ['assets/css/profile.css'];
require __DIR__ . '/layout.php';
