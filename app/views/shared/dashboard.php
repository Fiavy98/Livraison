<?php
$pending = isset($statistiques) ? (int) $statistiques['pending'] : count(
    array_filter($rows, static function ($row) {
        return $row['status'] === 'EN_ATTENTE';
    }),
);
$active = isset($statistiques) ? (int) $statistiques['active'] : count(
    array_filter($rows, static function ($row) {
        return in_array($row['status'], ['ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT'], true);
    }),
);
$done = isset($statistiques) ? (int) $statistiques['done'] : count(
    array_filter($rows, static function ($row) {
        return in_array($row['status'], ['LIVREE', 'ECHEC'], true);
    }),
);
?>
<section class="overview-banner">
    <div>
        <p class="eyebrow">CHAQUE DEMANDE A SA PROCHAINE ÉTAPE</p>
        <h2><?= $role === 'client' ? 'Vos colis avancent.<br>Gardez une vue d’ensemble.' : 'Les bons départs<br>se préparent ici.' ?></h2>
        <p><?= $role === 'client' ? 'Retrouvez vos demandes, leurs détails et leur historique dans votre espace.' : 'Consultez les demandes à traiter et organisez les prochaines livraisons.' ?></p>
    </div>
    <span class="overview-symbol" aria-hidden="true">↗</span>
</section>
<section class="cards three stats">
    <article class="card">
        <span>À traiter</span>
        <strong><?= $pending ?></strong>
        <small>Demandes en attente</small>
    </article>
    <article class="card">
        <span>En cours</span>
        <strong><?= $active ?></strong>
        <small>Acceptées ou en livraison</small>
    </article>
    <article class="card">
        <span>Terminées</span>
        <strong><?= $done ?></strong>
        <small>Livrées ou en échec</small>
    </article>
</section>
<div class="section-heading">
    <h2>Demandes récentes</h2>
    <a class="button" href="<?= $e($url($role === 'client' ? '/client/livraisons/nouvelle' : '/gestion/demandes')) ?>"><?= $role === 'client' ? '+ Nouvelle demande' : 'Traiter les demandes →' ?></a>
</div>
<section class="card">
    <form class="filters" method="get" action="<?= $e($currentPath) ?>">
        <div>
            <label for="dashboard-search">Rechercher une livraison</label>
            <input id="dashboard-search" name="q" value="<?= $e($search ?? '') ?>" placeholder="Suivi, destinataire, destination…" />
        </div>
        <div>
            <label for="dashboard-status">État</label>
            <select id="dashboard-status" name="statut">
                <option value="">Tous les états</option>
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= $e($value) ?>" <?= ($status ?? '') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit">Filtrer</button>
        <a href="<?= $e($currentPath) ?>">Réinitialiser</a>
    </form>
</section>
<?php require __DIR__ . '/table.php'; ?>
<?php if ($role === 'management'): ?>
    <p class="muted">Les dix dernières demandes correspondant aux filtres sont affichées.</p>
<?php endif; ?>
<?php if (isset($totalPages) && $totalPages > 1): ?>
    <nav class="pagination" aria-label="Pagination">
        <?php
        $paginationQuery = [];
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
