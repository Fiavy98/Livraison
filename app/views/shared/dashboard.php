<?php
$pending = count(
    array_filter($rows, static function ($row) {
        return $row['status'] === 'EN_ATTENTE';
    }),
);
$active = count(
    array_filter($rows, static function ($row) {
        return in_array($row['status'], ['ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT'], true);
    }),
);
$done = count(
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
<?php require __DIR__ . '/table.php'; ?>
