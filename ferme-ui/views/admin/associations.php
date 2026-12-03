<?php

ob_start();
?>
<div class="stats">
  <div class="stat"><span>Associations</span><b><?= (int) $totalAssociations ?></b></div>
  <div class="stat"><span>Dons reçus</span><b><?= (int) $totalDons ?></b></div>
  <div class="stat"><span>Dons en attente</span><b><?= (int) $donsEnAttente ?></b></div>
</div>

<div class="card">
  <div class="bar">
    <form class="filtre" method="get" action="index.php">
      <input type="hidden" name="action" value="admin_associations">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher une association..." aria-label="Rechercher">
      <select name="domaine" aria-label="Filtrer par domaine">
        <option value="">Tous les domaines</option>
        <?php foreach (AssociationController::DOMAINES as $d): ?>
          <option value="<?= e($d) ?>" <?= $domaine === $d ? 'selected' : '' ?>><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn sec" type="submit">Rechercher</button>
      <?php if ($q !== '' || $domaine !== ''): ?><a class="btn sec" href="index.php?action=admin_associations">Réinitialiser</a><?php endif; ?>
    </form>
    <a class="btn" href="index.php?action=admin_association_form">Ajouter une association</a>
  </div>
  <table>
    <thead><tr><th>ID</th><th>Image</th><th>Nom</th><th>Domaine</th><th>Email</th><th>Téléphone</th><th>Dons</th><th>Créée le</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($associations as $a): ?>
      <tr>
        <td><?= $a->getIdAssociation() ?></td>
        <td><img class="miniature" src="<?= e(AssociationController::imageSrc($a)) ?>" alt=""></td>
        <td><?= e($a->getNom()) ?></td>
        <td><span class="badge"><?= e($a->getDomaine()) ?></span></td>
        <td><?= e($a->getEmail()) ?></td>
        <td><?= e($a->getTelephone()) ?></td>
        <td><?= $a->getNbDons() ?></td>
        <td><?= e($a->getDateCreation() !== '' ? date('d/m/Y', strtotime($a->getDateCreation())) : '—') ?></td>
        <td>
          <a class="btn sm sec" href="index.php?action=association&id=<?= $a->getIdAssociation() ?>">Voir</a>
          <a class="btn sm sec" href="index.php?action=admin_association_form&id=<?= $a->getIdAssociation() ?>">Modifier</a>
          <form class="inline" method="post" action="index.php?action=admin_association_delete" data-confirm="Supprimer cette association et tous ses dons ?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a->getIdAssociation() ?>">
            <button class="btn sm del" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($associations)): ?><tr><td colspan="9">Aucune association.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Gestion des associations';
$activePage = 'associations';
require __DIR__ . '/../layout_admin.php';
