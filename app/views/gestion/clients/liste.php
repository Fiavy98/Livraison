<p class="intro">Consultez les coordonnées des clients et gérez leurs comptes.</p>
<?php if (($_GET['succes'] ?? '') === 'suppression'): ?>
    <p class="notice success" role="status">Le compte client a été supprimé.</p>
<?php endif; ?>
<div class="actions">
    <a class="button" href="<?= $e($url('/gestion/clients/nouveau')) ?>">Nouveau client</a>
</div>
<form method="get" action="<?= $e($url('/gestion/clients')) ?>" class="filters">
    <div>
        <label for="client-search">Rechercher un client</label>
        <input id="client-search" name="q" value="<?= $e($recherche) ?>" placeholder="Nom, e-mail ou téléphone">
    </div>
    <button type="submit">Rechercher</button>
    <a href="<?= $e($url('/gestion/clients')) ?>">Réinitialiser</a>
</form>
<p><?= $e($total) ?> client(s)</p>
<?php if ($clients === []): ?>
    <section class="card empty">
        <h2>Aucun client à afficher</h2>
        <p>Élargissez votre recherche ou créez un nouveau client.</p>
    </section>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Liste des clients</caption>
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Téléphone</th>
                    <th scope="col">État</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td><?= $e($client['nom']) ?></td>
                        <td><?= $e($client['courriel']) ?></td>
                        <td><?= $e($client['telephone']) ?></td>
                        <td><?= (int) $client['est_actif'] === 1 ? 'Actif' : 'Inactif' ?></td>
                        <td>
                            <a href="<?= $e($url('/gestion/clients/' . $client['id'])) ?>">Voir</a>
                            <a href="<?= $e($url('/gestion/clients/' . $client['id'] . '/modifier')) ?>">Modifier</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="actions" aria-label="Pagination des clients">
            <?php if ($page > 1): ?>
                <a href="<?= $e($url('/gestion/clients') . '?' . http_build_query(['q' => $recherche, 'page' => $page - 1])) ?>">Précédent</a>
            <?php endif; ?>
            <span>Page <?= $e($page) ?> sur <?= $e($pages) ?></span>
            <?php if ($page < $pages): ?>
                <a href="<?= $e($url('/gestion/clients') . '?' . http_build_query(['q' => $recherche, 'page' => $page + 1])) ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
