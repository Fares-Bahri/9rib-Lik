<?php



ob_start();
$userNavActive = 'solidarite';

$nomVal   = (string) ($_POST['nom_donneur'] ?? $user->getNomComplet());
$emailVal = (string) ($_POST['email_donneur'] ?? $user->getEmail());
$typeVal  = (string) ($_POST['type_don'] ?? 'financier');
if (!isset(DonController::TYPES_DON[$typeVal])) {
    $typeVal = 'financier';
}
$montantVal  = (string) ($_POST['montant'] ?? '');
$descVal     = (string) ($_POST['description'] ?? '');

$descriptions = [
    'financier'   => 'Un montant en dinars versé à l\'association.',
    'alimentaire' => 'Produits alimentaires : conserves, farine, huile…',
    'materiel'    => 'Vêtements, fournitures scolaires, équipement…',
];
?>
<main class="profil-page">
  <?php require __DIR__ . '/_user_nav.php'; ?>

  <a class="retour-lien" href="index.php?action=association&id=<?= $association->getIdAssociation() ?>">← Retour à l'association</a>

  <section class="carte-profil don-carte">
    <header>
      <h2>Faire un don</h2>
      <p>Votre don sera examiné par l'association bénéficiaire. Vous pourrez suivre son statut dans « Mes dons ».</p>
    </header>

    <div class="assoc-recap">
      <img src="<?= e(AssociationController::imageSrc($association)) ?>" alt="">
      <div>
        <span class="tag"><?= e($association->getDomaine()) ?></span>
        <strong><?= e($association->getNom()) ?></strong>
        <small><?= e($association->getAdresse()) ?></small>
      </div>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=don_form&id=<?= $association->getIdAssociation() ?>" data-don-form>
      <?= csrf_field() ?>
      <input type="hidden" name="id_association" value="<?= $association->getIdAssociation() ?>">

      <p class="section-titre">Vos coordonnées</p>
      <div class="duo">
        <div class="champ">
          <label for="nom_donneur">Nom du donneur</label>
          <input type="text" id="nom_donneur" name="nom_donneur" required minlength="2" maxlength="100" value="<?= e($nomVal) ?>" autocomplete="name">
        </div>
        <div class="champ">
          <label for="email_donneur">Adresse e-mail</label>
          <input type="email" id="email_donneur" name="email_donneur" required maxlength="100" value="<?= e($emailVal) ?>" autocomplete="email">
        </div>
      </div>

      <p class="section-titre">Type de don</p>
      <div class="choix-type choix-don" role="radiogroup" aria-label="Type de don">
        <?php foreach (DonController::TYPES_DON as $code => $label): ?>
          <label class="type-option">
            <input type="radio" name="type_don" value="<?= e($code) ?>" <?= $typeVal === $code ? 'checked' : '' ?>>
            <span class="type-puce" aria-hidden="true"></span>
            <span><strong><?= e($label) ?></strong><small><?= e($descriptions[$code]) ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>

      <div class="champ" data-champ-montant <?= $typeVal !== 'financier' ? 'hidden' : '' ?>>
        <label for="montant">Montant (TND)</label>
        <input type="number" id="montant" name="montant" min="0.01" step="0.01" value="<?= e($montantVal) ?>" <?= $typeVal === 'financier' ? 'required' : '' ?>>
        <small>Uniquement pour les dons financiers.</small>
      </div>

      <div class="champ">
        <label for="description">Description du don</label>
        <textarea id="description" name="description" rows="5" minlength="5" maxlength="1000" required placeholder="Décrivez votre don (nature, quantité, précisions…)"><?= e($descVal) ?></textarea>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-principal">Envoyer le don</button>
        <a class="btn btn-secondaire" href="index.php?action=association&id=<?= $association->getIdAssociation() ?>">Annuler</a>
      </div>
    </form>
  </section>
</main>
<?php
$content = ob_get_clean();
$title = 'Faire un don - ' . $association->getNom();
$activeNav = 'solidarite';
$extraCss = ['assets/css/profile.css', 'assets/css/solidarite.css'];
$extraJs = ['assets/js/solidarite.js'];
require __DIR__ . '/../layout.php';
