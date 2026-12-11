<p class="intro">Consultez les connexions échouées et les opérations sensibles enregistrées.</p>

<section class="card">
    <form class="filters" method="get" action="<?= $e($url('/admin/journal')) ?>">
        <div>
            <label for="filter-action">Action</label>
            <select id="filter-action" name="action">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $option): ?>
                    <option value="<?= $e($option) ?>" <?= $filtres['action'] === $option ? 'selected' : '' ?>>
                        <?= $e($option) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="filter-user">Utilisateur</label>
            <input id="filter-user" name="utilisateur" value="<?= $e($filtres['utilisateur']) ?>" placeholder="Nom, e-mail ou identifiant">
        </div>
        <div>
            <label for="filter-start">Depuis</label>
            <input id="filter-start" type="date" name="debut" value="<?= $e($filtres['debut']) ?>">
        </div>
        <div>
            <label for="filter-end">Jusqu’au</label>
            <input id="filter-end" type="date" name="fin" value="<?= $e($filtres['fin']) ?>">
        </div>
        <button type="submit">Filtrer</button>
        <a href="<?= $e($url('/admin/journal')) ?>">Réinitialiser</a>
    </form>
</section>

<p><?= $e($total) ?> événement(s)</p>

<?php if ($journal === []): ?>
    <section class="card empty">
        <h2>Aucun événement trouvé</h2>
    </section>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Journal des actions sensibles</caption>
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Action</th>
                    <th scope="col">Utilisateur</th>
                    <th scope="col">Ressource</th>
                    <th scope="col">Adresse IP</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($journal as $evenement): ?>
                    <tr>
                        <td><?= $e($evenement['date_creation']) ?></td>
                        <td><?= $e($evenement['action']) ?></td>
                        <td>
                            <?php if ($evenement['nom_utilisateur'] !== null): ?>
                                <?= $e($evenement['nom_utilisateur']) ?> (<?= $e($evenement['courriel_utilisateur']) ?>)
                            <?php elseif ($evenement['utilisateur_id'] !== null): ?>
                                Compte #<?= $e($evenement['utilisateur_id']) ?>
                            <?php else: ?>
                                Visiteur non connecté
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $e($evenement['ressource'] ?? '') ?>
                            <?= $evenement['ressource_id'] !== null ? '#' . $e($evenement['ressource_id']) : '' ?>
                        </td>
                        <td><?= $e($evenement['adresse_ip'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination du journal">
            <?php if ($page > 1): ?>
                <?php $precedent = $filtres + ['page' => $page - 1]; ?>
                <a class="button secondary" href="<?= $e($url('/admin/journal') . '?' . http_build_query($precedent)) ?>">Précédent</a>
            <?php endif; ?>
            <span>Page <?= $e($page) ?> sur <?= $e($pages) ?></span>
            <?php if ($page < $pages): ?>
                <?php $suivant = $filtres + ['page' => $page + 1]; ?>
                <a class="button" href="<?= $e($url('/admin/journal') . '?' . http_build_query($suivant)) ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
