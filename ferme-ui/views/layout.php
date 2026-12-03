<?php





$flash = flash();
$activeNav = $activeNav ?? '';
$extraCss = $extraCss ?? [];
$extraJs = $extraJs ?? [];

$navNom = trim((string) ($_SESSION['username'] ?? ''));
$navInitiales = '';
if ($navNom !== '') {
  foreach (preg_split('/\s+/u', $navNom) as $mot) {
    if ($mot !== '') {
      $navInitiales .= mb_strtoupper(mb_substr($mot, 0, 1));
    }
  }
  $navInitiales = mb_substr($navInitiales, 0, 2);
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <script src="assets/js/theme-init.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/theme-init.js') ?>"></script>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Ferme') ?></title>
  <link rel="stylesheet" href="assets/css/front.css">
  <link rel="stylesheet" href="assets/css/assistant.css">
  <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= e($css) ?>">
  <?php endforeach; ?>
  <link rel="stylesheet" href="assets/css/theme.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/theme.css') ?>">
</head>

<body>
  <nav class="nav">
    <a class="marque" href="index.php?action=home">Du champ à l'assiette</a>
    <div class="nav-liens">
      <button type="button" class="theme-toggle" data-theme-toggle aria-label="Changer de thème"></button>
      <?php if (AuthController::isAuthenticated()): ?>
        <a href="index.php?action=fermes">Fermes</a>
        <a href="frontend/produits.html">Boutique</a>
        <a href="index.php?action=associations" class="<?= $activeNav === 'solidarite' ? 'on' : '' ?>">Solidarité</a>
        <a href="index.php?action=mes_dons" class="<?= $activeNav === 'dons' ? 'on' : '' ?>">Mes dons</a>
        <?php if (AuthController::hasRole('admin')): ?><a href="index.php?action=admin_dashboard">Tableau de bord</a><?php endif; ?>
        <a href="index.php?action=profile" class="<?= $activeNav === 'profile' ? 'on' : '' ?>"><span class="nav-initiales" aria-hidden="true"><?= e($navInitiales ?: '?') ?></span>Mon profil</a>
        <a href="index.php?action=logout" class="btn">Déconnexion</a>
      <?php else: ?>
        <a href="index.php?action=login">Connexion</a>
        <a href="index.php?action=register" class="btn">Inscription</a>
      <?php endif; ?>
    </div>
  </nav>
  <?php if ($flash): ?><div class="alert alert-success flash"><?= e($flash) ?></div><?php endif; ?>
  <?= $content ?>
  <footer>Projet Technologies Web 2A · Gestion des fermes</footer>

  <div class="assistant" data-assistant>
    <button class="assistant-toggle" type="button" aria-expanded="false" aria-controls="assistant-panel">
      <span class="assistant-point" aria-hidden="true"></span>Assistant
    </button>
    <section class="assistant-panel" id="assistant-panel" aria-label="Assistant 9rib Lik" hidden>
      <header class="assistant-entete">
        <div>
          <strong>Assistant 9rib Lik</strong>
          <small>Réponses locales, sans service externe</small>
        </div>
        <button class="assistant-fermer" type="button" aria-label="Fermer l'assistant">×</button>
      </header>
      <div class="assistant-messages" id="assistant-messages" aria-live="polite">
        <div class="assistant-msg bot">Bonjour ! Posez-moi une question sur les produits, les fermes ou votre compte.</div>
      </div>
      <form class="assistant-form" id="assistant-form">
        <label class="sr-only" for="assistant-input">Votre question</label>
        <input type="text" id="assistant-input" name="message" maxlength="300" placeholder="Votre question…" autocomplete="off" required>
        <button type="submit">Envoyer</button>
      </form>
    </section>
  </div>

  <script src="assets/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
  <script src="assets/js/assistant.js" defer></script>
  <?php foreach ($extraJs as $js): ?>
    <script src="<?= e($js) ?>" defer></script>
  <?php endforeach; ?>
</body>

</html>