<?php




$userNavActive = $userNavActive ?? 'profil';
?>
<nav class="espace-nav" aria-label="Navigation de l'espace utilisateur">
  <a href="index.php?action=profile" class="<?= $userNavActive === 'profil' ? 'on' : '' ?>"<?= $userNavActive === 'profil' ? ' aria-current="page"' : '' ?>>Mon profil</a>
  <a href="index.php?action=associations" class="<?= $userNavActive === 'solidarite' ? 'on' : '' ?>"<?= $userNavActive === 'solidarite' ? ' aria-current="page"' : '' ?>>Solidarité et Dons</a>
  <a href="index.php?action=mes_dons" class="<?= $userNavActive === 'dons' ? 'on' : '' ?>"<?= $userNavActive === 'dons' ? ' aria-current="page"' : '' ?>>Mes dons</a>
</nav>
