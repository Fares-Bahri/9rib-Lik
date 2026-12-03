<?php

ob_start();
$edit = $association->getIdAssociation() > 0;
$dateVal = $association->getDateCreation() !== '' ? $association->getDateCreation() : date('Y-m-d');
?>
<div class="card">
  <?php if (!empty($errors)): ?>
    <div class="alert alert-error"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div>
  <?php endif; ?>
  <form class="f" method="post" action="index.php?action=admin_association_form<?= $edit ? '&id=' . $association->getIdAssociation() : '' ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Nom de l'association
      <input type="text" name="nom" required minlength="2" maxlength="100" value="<?= e($association->getNom()) ?>" placeholder="Ex : Association Terre Verte">
    </label>
    <div class="duo">
      <label>Domaine
        <select name="domaine" required>
          <option value="">Choisir...</option>
          <?php foreach (AssociationController::DOMAINES as $d): ?>
            <option value="<?= e($d) ?>" <?= $association->getDomaine() === $d ? 'selected' : '' ?>><?= e($d) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Date de création
        <input type="date" name="date_creation" required max="<?= date('Y-m-d') ?>" value="<?= e($dateVal) ?>">
      </label>
    </div>
    <div class="duo">
      <label>Email
        <input type="email" name="email" required maxlength="100" value="<?= e($association->getEmail()) ?>" placeholder="contact@association.tn">
      </label>
      <label>Téléphone
        <input type="tel" name="telephone" required maxlength="30" value="<?= e($association->getTelephone()) ?>" placeholder="+216 71 000 000">
      </label>
    </div>
    <label>Adresse
      <input type="text" name="adresse" required maxlength="150" value="<?= e($association->getAdresse()) ?>" placeholder="Rue, ville">
    </label>
    <label>Description <small>10 à 1000 caractères</small>
      <textarea name="description" rows="5" required minlength="10" maxlength="1000"><?= e($association->getDescription()) ?></textarea>
    </label>
    <label>Image de l'association <small>JPG, PNG ou WebP — 2 Mo maximum</small>
      <img class="apercu-assoc" src="<?= e(AssociationController::imageSrc($association)) ?>" alt="Aperçu de l'image">
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
      <?php if ($edit): ?><small>Laisser vide pour conserver l'image actuelle.</small><?php endif; ?>
    </label>
    <div class="actions">
      <button class="btn" type="submit"><?= $edit ? 'Mettre à jour' : "Enregistrer l'association" ?></button>
      <a class="btn sec" href="index.php?action=admin_associations">Annuler</a>
    </div>
  </form>
</div>
<?php
$content = ob_get_clean();
$title = $edit ? "Modifier l'association" : 'Ajouter une association';
$activePage = 'associations';
require __DIR__ . '/../layout_admin.php';
