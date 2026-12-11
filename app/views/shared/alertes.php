<section class="card" aria-labelledby="titre-alertes">
    <h2 id="titre-alertes"><?= $e($t('Alertes')) ?></h2>
    <?php if (!$notificationsActives): ?>
        <p><?= $e($t('Notifications désactivées. Vous pouvez les réactiver dans les préférences.')) ?></p>
        <a href="<?= $e($url('/compte/preferences')) ?>"><?= $e($t('Préférences')) ?></a>
    <?php elseif ($statistiques['late'] === 0 && $statistiques['waiting_long'] === 0): ?>
        <p role="status"><?= $e($t('Aucune alerte sur cette période.')) ?></p>
    <?php else: ?>
        <ul class="dashboard-alerts">
            <?php foreach ([
                'retard' => ['late', 'Demandes en retard'],
                'attente_longue' => ['waiting_long', 'Attente depuis plus de 48 heures'],
            ] as $filtre => $definition): ?>
                <?php if ($statistiques[$definition[0]] === 0) continue; ?>
                <li data-alerte="<?= $e($filtre) ?>">
                    <span class="alert-icon" aria-hidden="true">⚠</span>
                    <strong><?= $e($t($definition[1])) ?> : <?= $statistiques[$definition[0]] ?></strong>
                    <a href="<?= $e($url($listeBase) . '?' . http_build_query(array_merge(
                        $criteresPeriode, ['alerte' => $filtre]
                    ))) ?>"><?= $e($t('Voir les demandes')) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
