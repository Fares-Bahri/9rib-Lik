<?php

ob_start();
$userNavActive = 'solidarite';
$dateCreation = $association->getDateCreation() !== ''
    ? date('d/m/Y', strtotime($association->getDateCreation()))
    : '—';
$telLien = preg_replace('/[^0-9+]/', '', $association->getTelephone());
?>
<main class="profil-page">
  <?php require __DIR__ . '/_user_nav.php'; ?>

  <a class="retour-lien" href="index.php?action=associations">← Retour aux associations</a>

  <article class="assoc-detail">
    <div class="assoc-banniere">
      <img src="<?= e(AssociationController::imageSrc($association)) ?>" alt="<?= e($association->getNom()) ?>">
    </div>
    <div class="assoc-detail-corps">
      <div class="assoc-detail-titre">
        <div>
          <span class="tag"><?= e($association->getDomaine()) ?></span>
          <h1><?= e($association->getNom()) ?></h1>
          <p class="assoc-meta"><?= e($association->getAdresse()) ?></p>
        </div>
        <a class="btn btn-principal" href="index.php?action=don_form&id=<?= $association->getIdAssociation() ?>">Faire un don</a>
      </div>

      <p class="assoc-description"><?= nl2br(e($association->getDescription())) ?></p>

      <div class="fiche">
        <div><small>Adresse</small><strong><?= e($association->getAdresse()) ?></strong></div>
        <div><small>Email</small><strong><a href="mailto:<?= e($association->getEmail()) ?>"><?= e($association->getEmail()) ?></a></strong></div>
        <div><small>Téléphone</small><strong><a href="tel:<?= e($telLien) ?>"><?= e($association->getTelephone()) ?></a></strong></div>
        <div><small>Date de création</small><strong><?= e($dateCreation) ?></strong></div>
        <div><small>Dons reçus</small><strong><?= $association->getNbDons() ?></strong></div>
      </div>

      <div class="assoc-cta">
        <p>Soutenir cette association</p>
        <a class="btn btn-principal" href="index.php?action=don_form&id=<?= $association->getIdAssociation() ?>">Faire un don à <?= e($association->getNom()) ?></a>
      </div>
    </div>
  </article>
</main>
<?php
$content = ob_get_clean();
$title = $association->getNom() . ' - Solidarité';
$activeNav = 'solidarite';
$extraCss = ['assets/css/profile.css', 'assets/css/solidarite.css'];
require __DIR__ . '/../layout.php';
