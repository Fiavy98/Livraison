<div class="actions">
    <a href="<?= $e($url('/gestion/clients')) ?>">← Liste des clients</a>
    <a class="button" href="<?= $e($url('/gestion/clients/' . $client['id'] . '/modifier')) ?>">Modifier</a>
    <a class="button secondary" href="<?= $e($url('/gestion/clients/' . $client['id'] . '/supprimer')) ?>">Supprimer</a>
</div>
<?php if (($_GET['succes'] ?? '') === 'enregistrement'): ?>
    <p class="notice success" role="status">Les coordonnées du client ont été enregistrées.</p>
<?php endif; ?>
<section class="card">
    <h2><?= $e($client['nom']) ?></h2>
    <dl>
        <dt>Adresse e-mail</dt>
        <dd><?= $e($client['courriel']) ?></dd>
        <dt>Téléphone</dt>
        <dd><?= $e($client['telephone']) ?></dd>
        <dt>État du compte</dt>
        <dd><?= (int) $client['est_actif'] === 1 ? 'Actif' : 'Inactif' ?></dd>
        <dt>Inscription</dt>
        <dd><?= $e($client['date_creation']) ?></dd>
        <dt>Demandes de livraison</dt>
        <dd><?= $e($nombreLivraisons) ?></dd>
    </dl>
</section>
