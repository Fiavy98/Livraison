<section class="card">
    <h2>Messages communs</h2>
    <div class="notice success" role="status">
        <strong>Exemple de succès.</strong>
        Votre demande a bien été enregistrée.
    </div>
    <div class="notice failure" role="alert">
        <strong>Exemple d’erreur.</strong>
        Vérifiez les champs obligatoires avant de continuer.
    </div>
    <p class="muted">
        Ces messages illustrent le futur retour utilisateur ; aucune opération n’a été effectuée.
    </p>
</section>
<section class="card">
    <h2>États de livraison</h2>
    <div class="actions">
        <?php foreach ( $statuses as $value => $label ): ?>
            <span class="badge status-<?= $e($value) ?>"><?= $e($label) ?></span>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/empty.php'; ?>
<section class="card">
    <h2>Pages d’erreur</h2>
    <div class="actions">
        <?php foreach ( [403, 404, 500] as $value ): ?>
            <a class="button secondary" href="<?= $e($url('/erreurs/' . $value)) ?>">Voir la page <?= $value ?></a>
        <?php endforeach; ?>
    </div>
</section>
