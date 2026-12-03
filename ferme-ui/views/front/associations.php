<?php

ob_start();
$userNavActive = 'solidarite';
?>
<main class="profil-page">
  <?php require __DIR__ . '/_user_nav.php'; ?>

  <header class="entete-solidarite">
    <div>
      <h1>Solidarité et Dons</h1>
      <p>Soutenez les associations partenaires : don financier, alimentaire ou matériel.</p>
    </div>
    <a class="btn btn-secondaire" href="index.php?action=mes_dons">Mes dons</a>
  </header>

  <form class="filtres filtres-solidarite" method="get" action="index.php">
    <input type="hidden" name="action" value="associations">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher une association" aria-label="Rechercher une association">
    <select name="domaine" aria-label="Filtrer par domaine">
      <option value="">Tous les domaines</option>
      <?php foreach (AssociationController::DOMAINES as $d): ?>
        <option value="<?= e($d) ?>" <?= $domaine === $d ? 'selected' : '' ?>><?= e($d) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit">Filtrer</button>
    <?php if ($q !== '' || $domaine !== ''): ?><a class="btn btn-secondaire" href="index.php?action=associations">Réinitialiser</a><?php endif; ?>
  </form>

  <?php if (empty($associations)): ?>
    <p class="empty">Aucune association ne correspond à votre recherche.</p>
  <?php else: ?>
  <div class="grille-assoc">
    <?php foreach ($associations as $a): ?>
    <article class="carte-assoc">
      <div class="assoc-media">
        <img src="<?= e(AssociationController::imageSrc($a)) ?>" alt="<?= e($a->getNom()) ?>" loading="lazy">
        <span class="assoc-domaine"><?= e($a->getDomaine()) ?></span>
      </div>
      <div class="assoc-corps">
        <h3><?= e($a->getNom()) ?></h3>
        <p class="assoc-desc"><?= e(mb_strimwidth($a->getDescription(), 0, 130, '…')) ?></p>
        <p class="assoc-meta"><?= e($a->getAdresse()) ?></p>
        <div class="assoc-actions">
          <a class="btn btn-secondaire" href="index.php?action=association&id=<?= $a->getIdAssociation() ?>">Voir détails</a>
          <a class="btn btn-principal" href="index.php?action=don_form&id=<?= $a->getIdAssociation() ?>">Faire un don</a>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
<?php
$content = ob_get_clean();
$title = 'Solidarité et Dons';
$activeNav = 'solidarite';
$extraCss = ['assets/css/profile.css', 'assets/css/solidarite.css'];
require __DIR__ . '/../layout.php';
