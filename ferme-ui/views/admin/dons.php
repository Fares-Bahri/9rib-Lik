<?php





ob_start();

$paramsRetour = [
    'action'         => 'admin_dons',
    'q'              => $q,
    'type'           => $type,
    'statut'         => $statut,
    'association_id' => $associationId > 0 ? (string) $associationId : '',
];
$paramsRetour = array_filter($paramsRetour, fn($v) => $v !== '');
$retour = 'index.php?' . http_build_query($paramsRetour);

$libellesAction = ['accepte' => 'Accepter', 'refuse' => 'Refuser', 'en_attente' => 'Remettre en attente'];
?>
<div class="stats">
  <div class="stat"><span>Total des dons</span><b><?= (int) $totalDons ?></b></div>
  <div class="stat"><span>En attente</span><b><?= (int) $enAttente ?></b></div>
  <div class="stat"><span>Acceptés</span><b><?= (int) $acceptes ?></b></div>
  <div class="stat"><span>Refusés</span><b><?= (int) $refuses ?></b></div>
</div>

<div class="card">
  <div class="bar">
    <form class="filtre" method="get" action="index.php">
      <input type="hidden" name="action" value="admin_dons">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Donneur, email, description..." aria-label="Rechercher">
      <select name="type" aria-label="Filtrer par type de don">
        <option value="">Tous les types</option>
        <?php foreach (DonController::TYPES_DON as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $type === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="statut" aria-label="Filtrer par statut">
        <option value="">Tous les statuts</option>
        <?php foreach (DonController::STATUTS as $code => $label): ?>
          <option value="<?= e($code) ?>" <?= $statut === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="association_id" aria-label="Filtrer par association">
        <option value="">Toutes les associations</option>
        <?php foreach ($associations as $a): ?>
          <option value="<?= $a->getIdAssociation() ?>" <?= $associationId === $a->getIdAssociation() ? 'selected' : '' ?>><?= e($a->getNom()) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn sec" type="submit">Rechercher</button>
      <?php if ($q !== '' || $type !== '' || $statut !== '' || $associationId > 0): ?><a class="btn sec" href="index.php?action=admin_dons">Réinitialiser</a><?php endif; ?>
    </form>
  </div>

  <table>
    <thead>
      <tr><th>ID</th><th>Date</th><th>Donneur</th><th>Type</th><th>Montant</th><th>Description</th><th>Association</th><th>Statut</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($dons as $d): ?>
      <tr>
        <td><?= $d->getIdDon() ?></td>
        <td><?= e($d->getDateDon() !== '' ? date('d/m/Y', strtotime($d->getDateDon())) : '—') ?></td>
        <td>
          <strong><?= e($d->getNomDonneur()) ?></strong><br>
          <small><a href="mailto:<?= e($d->getEmailDonneur()) ?>"><?= e($d->getEmailDonneur()) ?></a></small>
        </td>
        <td><span class="badge"><?= e(DonController::TYPES_DON[$d->getTypeDon()] ?? $d->getTypeDon()) ?></span></td>
        <td><?= $d->getTypeDon() === 'financier' && $d->getMontant() !== null ? e(number_format($d->getMontant(), 2, ',', ' ')) . ' TND' : '—' ?></td>
        <td class="desc-cell" title="<?= e($d->getDescription()) ?>"><?= e(mb_strimwidth($d->getDescription(), 0, 70, '…')) ?></td>
        <td><?= e($d->getAssociationNom()) ?></td>
        <td><span class="badge <?= e(DonController::statutClasse($d->getStatut())) ?>"><?= e(DonController::STATUTS[$d->getStatut()] ?? $d->getStatut()) ?></span></td>
        <td>
          <?php foreach (DonController::STATUTS as $code => $libelle): ?>
            <?php if ($code === $d->getStatut()) { continue; } ?>
            <form class="inline" method="post" action="index.php?action=admin_don_statut">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $d->getIdDon() ?>">
              <input type="hidden" name="statut" value="<?= e($code) ?>">
              <input type="hidden" name="retour" value="<?= e($retour) ?>">
              <button class="btn sm <?= $code === 'refuse' ? 'del' : ($code === 'en_attente' ? 'sec' : '') ?>" type="submit"><?= e($libellesAction[$code]) ?></button>
            </form>
          <?php endforeach; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($dons)): ?><tr><td colspan="9">Aucun don ne correspond à votre recherche.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Gestion des dons';
$activePage = 'dons';
require __DIR__ . '/../layout_admin.php';
