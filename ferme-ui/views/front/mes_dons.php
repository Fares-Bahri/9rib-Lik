<?php

ob_start();
$userNavActive = 'dons';

$total = count($dons);
$enAttente = $acceptes = $refuses = 0;
foreach ($dons as $d) {
    if ($d->getStatut() === 'accepte') {
        $acceptes++;
    } elseif ($d->getStatut() === 'refuse') {
        $refuses++;
    } else {
        $enAttente++;
    }
}
?>
<main class="profil-page">
  <?php require __DIR__ . '/_user_nav.php'; ?>

  <header class="entete-solidarite">
    <div>
      <h1>Mes dons</h1>
      <p>Retrouvez vos dons et suivez leur statut : en attente, accepté ou refusé.</p>
    </div>
    <a class="btn btn-principal" href="index.php?action=associations">Faire un don</a>
  </header>

  <div class="dons-stats">
    <div class="stat-don"><span>Total des dons</span><b><?= $total ?></b></div>
    <div class="stat-don"><span>En attente</span><b><?= $enAttente ?></b></div>
    <div class="stat-don"><span>Acceptés</span><b><?= $acceptes ?></b></div>
    <div class="stat-don"><span>Refusés</span><b><?= $refuses ?></b></div>
  </div>

  <?php if ($total === 0): ?>
    <section class="carte-profil empty-dons">
      <header>
        <h2>Aucun don pour le moment</h2>
        <p>Découvrez les associations partenaires et soutenez une cause qui vous tient à cœur.</p>
      </header>
      <a class="btn btn-principal" href="index.php?action=associations">Découvrir les associations</a>
    </section>
  <?php else: ?>
    <section class="carte-profil table-carte">
      <div class="tableau-defilant">
        <table class="table-dons">
          <thead>
            <tr><th>Date</th><th>Type de don</th><th>Association</th><th>Montant</th><th>Statut</th><th>Description</th></tr>
          </thead>
          <tbody>
          <?php foreach ($dons as $d): ?>
            <tr>
              <td><?= e($d->getDateDon() !== '' ? date('d/m/Y', strtotime($d->getDateDon())) : '—') ?></td>
              <td><?= e(DonController::TYPES_DON[$d->getTypeDon()] ?? $d->getTypeDon()) ?></td>
              <td>
                <a href="index.php?action=association&id=<?= $d->getIdAssociation() ?>"><?= e($d->getAssociationNom()) ?></a>
              </td>
              <td>
                <?php if ($d->getTypeDon() === 'financier' && $d->getMontant() !== null): ?>
                  <?= e(number_format($d->getMontant(), 2, ',', ' ')) ?> TND
                <?php else: ?>—<?php endif; ?>
              </td>
              <td><span class="statut <?= e(DonController::statutClasse($d->getStatut())) ?>"><?= e(DonController::STATUTS[$d->getStatut()] ?? $d->getStatut()) ?></span></td>
              <td title="<?= e($d->getDescription()) ?>"><?= e(mb_strimwidth($d->getDescription(), 0, 60, '…')) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php
$content = ob_get_clean();
$title = 'Mes dons';
$activeNav = 'dons';
$extraCss = ['assets/css/profile.css', 'assets/css/solidarite.css'];
require __DIR__ . '/../layout.php';
