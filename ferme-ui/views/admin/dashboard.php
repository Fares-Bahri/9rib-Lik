<?php






ob_start();
?>
<div class="stats">
  <div class="stat"><span>Fermes</span><b><?= (int) $totalFermes ?></b></div>
  <div class="stat"><span>Produits</span><b><?= (int) $totalProduits ?></b></div>
  <div class="stat"><span>Utilisateurs</span><b><?= (int) $totalUsers ?></b></div>
  <div class="stat"><span>Profils producteurs</span><b><?= (int) $totalProducteurs ?></b></div>
  <div class="stat"><span>Comptes bloqués</span><b><?= (int) $totalBloques ?></b></div>
  <div class="stat"><span>Alertes de stock</span><b><?= (int) $totalAlertesStock ?></b></div>
  <div class="stat"><span>Associations</span><b><?= (int) $totalAssociations ?></b></div>
  <div class="stat"><span>Dons reçus</span><b><?= (int) $totalDons ?></b></div>
  <div class="stat"><span>Dons en attente</span><b><?= (int) $totalDonsAttente ?></b></div>
</div>

<div class="card">
  <h2>Accès rapides</h2>
  <p>Gérez les fermes, les stocks et les comptes de la plateforme.</p>
  <div class="quick-links">
    <a class="btn" href="index.php?action=admin_fermes">Gérer les fermes</a>
    <a class="btn sec" href="index.php?action=admin_produits">Gérer les produits</a>
    <a class="btn sec" href="index.php?action=admin_users">Gérer les utilisateurs</a>
    <a class="btn sec" href="index.php?action=admin_associations">Gérer les associations</a>
    <a class="btn sec" href="index.php?action=admin_dons">Gérer les dons</a>
    <a class="btn sec" href="index.php?action=profile">Mon profil</a>
  </div>
</div>

<div class="card">
  <h2>Recommandations de réapprovisionnement <span class="badge">Aide à la décision</span></h2>
  <p>Analyse automatique des stocks sous le seuil de 50. La quantité proposée permet de revenir à 100 unités (minimum 50).</p>
  <?php if (empty($alertesStock)): ?>
    <p class="empty-note">Aucune alerte : tous les stocks sont au-dessus du seuil.</p>
  <?php else: ?>
    <table>
      <thead><tr><th>Produit</th><th>Ferme</th><th>Stock actuel</th><th>Priorité</th><th>Réapprovisionnement conseillé</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($alertesStock as $p): [$label, $cls] = ProduitController::statut($p); ?>
        <tr>
          <td><?= e($p->getNom()) ?></td>
          <td><?= e($p->getFermeNom()) ?></td>
          <td><?= $p->getQuantiteStock() ?> <?= e($p->getUnite()) ?></td>
          <td><span class="badge <?= e($cls) ?>"><?= e($label) ?></span></td>
          <td><strong>+<?= ProduitController::quantiteSuggeree($p) ?> <?= e($p->getUnite()) ?></strong></td>
          <td><a class="btn sm sec" href="index.php?action=admin_produit_form&amp;id=<?= $p->getId() ?>">Réapprovisionner</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Dernières inscriptions</h2>
  <table>
    <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Type de compte</th><th>Inscription</th></tr></thead>
    <tbody>
    <?php foreach ($derniersInscrits as $u): ?>
      <tr>
        <td><?= e($u->getNomComplet()) ?></td>
        <td><?= e($u->getEmail()) ?></td>
        <td>
          <?php if ($u->getRole() === 'admin'): ?><span class="badge warn">Administrateur</span>
          <?php else: ?><span class="badge">Utilisateur</span><?php endif; ?>
        </td>
        <td>
          <?php if ($u->getRole() === 'admin'): ?>—
          <?php else: ?><span class="badge <?= $u->getTypeUser() === 'producteur' ? 'warn' : '' ?>"><?= e(AuthController::TYPES[$u->getTypeUser()] ?? 'Consommateur') ?></span><?php endif; ?>
        </td>
        <td><?= e($u->getDateCreation() !== '' ? date('d/m/Y', strtotime($u->getDateCreation())) : '—') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (empty($derniersInscrits)): ?><tr><td colspan="5">Aucun utilisateur.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Tableau de bord';
$activePage = 'dashboard';
require __DIR__ . '/../layout_admin.php';
