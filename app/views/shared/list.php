<section class="card">
    <form class="filters" method="get" action="<?= $e($currentPath) ?>" data-recherche-auto>
        <div>
            <label for="search"><?= $e($t('Rechercher une livraison')) ?></label>
            <input
                id="search"
                name="q"
                value="<?= $e($search) ?>"
                placeholder="Suivi, destinataire, destination…"
            />
        </div>
        <div>
            <label for="status"><?= $e($t('État')) ?></label>
            <select id="status" name="statut">
                <option value=""><?= $e($t('Tous les états')) ?></option>
                <?php foreach ( $statuses as $value => $label ): ?>
                    <option value="<?= $e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php require __DIR__ . '/dates_filtres.php'; ?>
        <div>
            <label for="alerte"><?= $e($t('Alertes')) ?></label>
            <select id="alerte" name="alerte">
                <option value=""><?= $e($t('Toutes')) ?></option>
                <option value="retard" <?= ($alerte ?? '') === 'retard' ? 'selected' : '' ?>><?= $e($t('Demandes en retard')) ?></option>
                <option value="attente_longue" <?= ($alerte ?? '') === 'attente_longue' ? 'selected' : '' ?>><?= $e($t('Attente depuis plus de 48 heures')) ?></option>
            </select>
        </div>
        <button type="submit"><?= $e($t('Filtrer')) ?></button>
        <a href="<?= $e($currentPath) ?>"><?= $e($t('Réinitialiser')) ?></a>
    </form>
</section>
<div class="section-heading">
    <?php $nombreResultats = $totalRows ?? count($rows); ?>
    <h2><?= $nombreResultats ?> résultat<?= $nombreResultats > 1 ? 's' : '' ?></h2>
    <?php if ($role === 'client'): ?>
        <a class="button" href="<?= $e($url('/client/livraisons/nouvelle')) ?>">+ Nouvelle demande</a>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/table.php'; ?>
<?php if (isset($totalPages) && $totalPages > 1): ?>
    <nav class="pagination" aria-label="Pagination">
        <?php
        $paginationQuery = $listeQuery ?? [];
        if (($search ?? '') !== '') $paginationQuery['q'] = $search;
        if (($status ?? '') !== '') $paginationQuery['statut'] = $status;
        ?>
        <?php if ($page > 1): ?>
            <?php $paginationQuery['page'] = $page - 1; ?>
            <a class="button secondary" href="<?= $e($currentPath . '?' . http_build_query($paginationQuery)) ?>">← Précédent</a>
        <?php endif; ?>

        <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>

        <?php if ($page < $totalPages): ?>
            <?php $paginationQuery['page'] = $page + 1; ?>
            <a class="button" href="<?= $e($currentPath . '?' . http_build_query($paginationQuery)) ?>">Suivant →</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
