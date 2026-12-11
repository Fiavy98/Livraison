<?php foreach ($erreursFiltres ?? [] as $erreurFiltre): ?>
    <p class="notice failure" role="alert"><?= $e($erreurFiltre) ?></p>
<?php endforeach; ?>
<input type="hidden" name="tri" value="<?= $e($tri ?? 'date') ?>">
<input type="hidden" name="ordre" value="<?= $e($ordre ?? 'desc') ?>">
<div>
    <label for="filter-start"><?= $e($t('Création à partir du')) ?></label>
    <input id="filter-start" name="debut" type="date" value="<?= $e($dateDebut ?? '') ?>">
</div>
<div>
    <label for="filter-end"><?= $e($t('Création jusqu’au')) ?></label>
    <input id="filter-end" name="fin" type="date" value="<?= $e($dateFin ?? '') ?>">
</div>
