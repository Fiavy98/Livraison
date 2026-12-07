<p class="intro">Bonjour <?= $e($nomLivreur) ?>. Retrouvez ici le résumé de vos missions.</p>
<section class="overview-banner">
    <div>
        <p class="eyebrow">VOTRE TOURNÉE</p>
        <h2>Vos missions, à chaque étape.</h2>
        <p>Retrouvez vos colis à récupérer, en cours de livraison et terminés.</p>
    </div>
    <span class="overview-symbol" aria-hidden="true">↗</span>
</section>
<section class="cards three stats">
    <article class="card"><span>À récupérer</span><strong><?= (int) $stats['pending'] ?></strong><small>Missions affectées</small></article>
    <article class="card"><span>En cours</span><strong><?= (int) $stats['active'] ?></strong><small>Colis récupérés ou en transit</small></article>
    <article class="card"><span>Terminées</span><strong><?= (int) $stats['done'] ?></strong><small>Livrées ou en échec</small></article>
</section>
<div class="section-heading">
    <h2>Missions récentes</h2>
    <div class="actions">
        <a class="button secondary" href="<?= $e($url('/livreur/missions/historique')) ?>">Historique</a>
        <a class="button" href="<?= $e($url('/livreur/missions')) ?>">Toutes mes missions →</a>
    </div>
</div>
<?php require __DIR__ . '/../shared/table.php'; ?>
<p class="muted">Les dix dernières affectations sont affichées.</p>
