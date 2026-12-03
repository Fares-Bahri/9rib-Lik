<?php




$activePage = $activePage ?? 'dashboard';
$extraCss = $extraCss ?? [];
$flash = flash();
$flashError = flash_error();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<script src="assets/js/theme-init.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/theme-init.js') ?>"></script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Administration') ?></title>
<link rel="stylesheet" href="assets/css/admin.css">
<?php foreach ($extraCss as $css): ?>
<link rel="stylesheet" href="<?= e($css) ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="assets/css/theme.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/theme.css') ?>">
</head>
<body>
<div class="wrap">
  <aside class="side">
    <a class="brand" href="index.php?action=admin_dashboard">● 9rib Lik · Admin</a>
    <a href="index.php?action=admin_dashboard" class="<?= $activePage === 'dashboard' ? 'on' : '' ?>">Tableau de bord</a>
    <a href="index.php?action=admin_fermes" class="<?= $activePage === 'fermes' ? 'on' : '' ?>">Fermes</a>
    <a href="index.php?action=admin_produits" class="<?= $activePage === 'produits' ? 'on' : '' ?>">Produits</a>
    <a href="index.php?action=admin_users" class="<?= $activePage === 'utilisateurs' ? 'on' : '' ?>">Utilisateurs</a>
    <a href="index.php?action=admin_associations" class="<?= $activePage === 'associations' ? 'on' : '' ?>">Associations</a>
    <a href="index.php?action=admin_dons" class="<?= $activePage === 'dons' ? 'on' : '' ?>">Dons</a>
    <a href="index.php?action=profile">Mon profil</a>
    <a href="index.php?action=fermes">Retour au site public</a>
    <div class="foot">
      <?= e($user ? $user->getNomComplet() : '') ?><br>
      <small>ADMINISTRATEUR</small><br>
      <a href="index.php?action=logout" style="padding:8px 0;border:0">Se déconnecter</a>
    </div>
  </aside>
  <div class="main">
    <div class="top"><h1><?= e($title ?? '') ?></h1><div class="top-actions"><button type="button" class="theme-toggle" data-theme-toggle aria-label="Changer de thème"></button><span class="env">BACKOFFICE</span></div></div>
    <div class="content">
      <?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>
      <?php if ($flashError): ?><div class="alert alert-error"><?= e($flashError) ?></div><?php endif; ?>
      <?= $content ?>
    </div>
  </div>
</div>
<script src="assets/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
