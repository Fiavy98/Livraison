<section class="card">
    <form class="filters" method="get" action="<?= $e($currentPath) ?>">
        <div>
            <label for="search">Rechercher une livraison</label>
            <input
                id="search"
                name="q"
                value="<?= $e($search) ?>"
                placeholder="Suivi, destinataire, destination…"
            />
        </div>
        <div>
            <label for="status">État</label>
            <select id="status" name="statut">
                <option value="">Tous les états</option>
                <?php foreach ( $statuses as $value => $label ): ?>
                    <option value="<?= $e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Filtrer</button>
        <a href="<?= $e($currentPath) ?>">Réinitialiser</a>
    </form>
</section>
<div class="section-heading">
    <h2><?= count($rows) ?> résultat<?= count($rows) > 1 ? 's' : '' ?></h2>
    <?php if ($role === 'client'): ?>
        <a class="button" href="<?= $e($url('/client/livraisons/nouvelle')) ?>">+ Nouvelle demande</a>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/table.php'; ?>
<p class="muted">
    Jeu d’exemple affiché en entier. La pagination sera reliée aux données lors du développement.
</p>
