<?php
$listeUrl = $url($listeBase) . '?' . http_build_query($listeQuery);
$baseDetail = ['client' => '/client/livraisons/', 'management' => '/gestion/demandes/',
    'courier' => '/livreur/missions/'][$role];
?>
<section class="overview-banner">
    <div>
        <p class="eyebrow">VOS LIVRAISONS EN UN COUP D’ŒIL</p>
        <h2><?= $role === 'courier' ? 'Préparez votre tournée.' : 'Organisez les prochaines livraisons.' ?></h2>
        <p>Consultez les résultats et les demandes à suivre en priorité.</p>
    </div>
    <span class="overview-symbol" aria-hidden="true">↗</span>
</section>
<?php require __DIR__ . '/alertes.php'; ?>
<section class="card">
    <h2><?= $e($t('Période')) ?></h2>
    <nav class="actions" aria-label="Choisir la période">
        <?php foreach ($choixPeriodes as $clePeriode => $nomPeriode): ?>
            <?php if ($clePeriode === 'personnalisee') continue; ?>
            <a class="button secondary"
                href="<?= $e($currentPath . '?' . http_build_query(array_merge($listeQuery, [
                    'periode' => $clePeriode, 'debut' => '', 'fin' => '',
                ]))) ?>"
                <?= $periode === $clePeriode ? 'aria-current="true"' : '' ?>>
                <?= $e($t($nomPeriode)) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <p><?= $e($t($choixPeriodes[$periode])) ?>
        <?php if ($dateDebut !== '' || $dateFin !== ''): ?>
            : <?= $e($dateDebut !== '' ? $dateDebut : 'début non limité') ?>
            au <?= $e($dateFin !== '' ? $dateFin : 'fin non limitée') ?>
        <?php endif; ?>
    </p>
    <form class="filters" method="get" action="<?= $e($currentPath) ?>" data-recherche-auto>
        <input type="hidden" name="periode" value="personnalisee">
        <div>
            <label for="dashboard-search"><?= $e($t('Rechercher une livraison')) ?></label>
            <input id="dashboard-search" name="q" value="<?= $e($search) ?>"
                placeholder="Suivi, destinataire, destination…">
        </div>
        <div>
            <label for="dashboard-status"><?= $e($t('État')) ?></label>
            <select id="dashboard-status" name="statut">
                <option value=""><?= $e($t('Tous les états')) ?></option>
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= $e($value) ?>" <?= $status === $value ? 'selected' : '' ?>>
                        <?= $e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php require __DIR__ . '/dates_filtres.php'; ?>
        <button type="submit"><?= $e($t('Appliquer')) ?></button>
        <a href="<?= $e($currentPath) ?>"><?= $e($t('Réinitialiser')) ?></a>
    </form>
    <p class="muted">Les indicateurs et les priorités couvrent les demandes créées pendant la période.
        La recherche et l’état filtrent uniquement la liste des demandes récentes.</p>
</section>
<section class="cards three stats" aria-label="Avancement">
    <article class="card" data-indicateur="pending">
        <span><?= $e($t($role === 'courier' ? 'À récupérer' : 'À traiter')) ?></span>
        <strong><?= $statistiques['pending'] ?></strong>
        <small><?= $role === 'courier' ? 'Missions affectées' : 'Demandes en attente' ?></small>
    </article>
    <article class="card" data-indicateur="active">
        <span><?= $e($t('En cours')) ?></span>
        <strong><?= $statistiques['active'] ?></strong>
        <small><?= $role === 'courier' ? 'Récupérées ou en transit' : 'Acceptées ou en livraison' ?></small>
    </article>
    <article class="card" data-indicateur="done">
        <span><?= $e($t('Terminées')) ?></span>
        <strong><?= $statistiques['done'] ?></strong>
        <small>Livrées ou en échec</small>
    </article>
</section>
<section class="cards three stats" aria-label="Résultats de la période">
    <?php foreach ([
        'total' => ['Total', 'Toutes les demandes de la période'],
        'today' => ['Créées aujourd’hui', $aujourdhui],
        'delivered' => ['Livrées', 'Réceptions confirmées'],
        'failed' => ['Échecs', 'Livraisons non abouties'],
        'late' => ['En retard', 'Date souhaitée dépassée, demande non terminée'],
    ] as $cle => $indicateur): ?>
        <article class="card" data-indicateur="<?= $e($cle) ?>">
            <span><?= $e($t($indicateur[0])) ?></span>
            <strong><?= $statistiques[$cle] ?></strong>
            <small><?= $e($indicateur[1]) ?></small>
        </article>
    <?php endforeach; ?>
    <article class="card" data-indicateur="success">
        <span><?= $e($t('Taux de réussite')) ?></span>
        <strong><?= $tauxReussite === null ? '—' : $e(number_format($tauxReussite, 1, ',', ' ')) . ' %' ?></strong>
        <small>Livrées parmi les livrées et les échecs</small>
    </article>
</section>
<section class="card">
    <h2><?= $e($t('À suivre en priorité')) ?></h2>
    <?php if ($role === 'management'): ?>
        <p>Acceptées sans livreur : <?= $statistiques['unassigned'] ?>.</p>
    <?php endif; ?>
    <?php if ($priorites === []): ?>
        <p role="status">Aucune demande en retard ou en attente d’affectation sur cette période.</p>
    <?php else: ?>
        <p>Les cinq premières demandes à suivre sont affichées.</p>
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Priorités de livraison</caption>
                <thead>
                    <tr>
                        <th scope="col">Suivi</th>
                        <th scope="col">Priorité</th>
                        <th scope="col">Date souhaitée</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($priorites as $priorite): ?>
                        <tr>
                            <td><?= $e($priorite['tracking_code']) ?></td>
                            <td>
                                <?php if ((int) $priorite['retard'] === 1): ?>En retard.<?php endif; ?>
                                <?php if ((int) $priorite['a_affecter'] === 1): ?>À affecter.<?php endif; ?>
                            </td>
                            <td><?= $e($priorite['desired_date'] ?? 'Non précisée') ?></td>
                            <td><a href="<?= $e($url($baseDetail . $priorite['id'])) ?>">Ouvrir la demande</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<section class="card">
    <h2><?= $e($t('Répartition par état')) ?></h2>
    <?php if ($statistiques['total'] === 0): ?>
        <p role="status">Aucune demande sur cette période. Essayez une autre période.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Nombre de demandes par état sur la période</caption>
                <thead>
                    <tr><th scope="col"><?= $e($t('État')) ?></th><th scope="col">Nombre</th><th scope="col">Consulter</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($repartition as $etat => $nombre): ?>
                        <?php if ($nombre === 0) continue; ?>
                        <tr data-etat="<?= $e($etat) ?>">
                            <td><?= $e($statuses[$etat]) ?></td>
                            <td><?= $nombre ?></td>
                            <td>
                                <a href="<?= $e($url($listeBase) . '?' . http_build_query(
                                    array_merge($criteresPeriode, ['statut' => $etat])
                                )) ?>"><?= $e($t('Voir les demandes')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<div class="section-heading">
    <h2><?= $e($t('Demandes récentes')) ?></h2>
    <a class="button" href="<?= $e($listeUrl) ?>">Voir tous les résultats →</a>
</div>
<p><?= count($rows) ?> demande(s) affichée(s) sur <?= $totalRows ?> résultat(s).</p>
<?php require __DIR__ . '/table.php'; ?>
<p class="muted">Dix résultats au maximum. Le tri et les critères sont conservés dans la liste complète.</p>
