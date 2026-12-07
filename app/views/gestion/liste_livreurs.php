<p class="intro">Consultez les comptes livreurs et leurs missions en cours.</p>
<?php if (($_GET['succes'] ?? '') === 'etat'): ?>
    <p class="notice success" role="status">Le compte livreur a été mis à jour.</p>
<?php elseif (($_GET['erreur'] ?? '') === 'etat'): ?>
    <p class="notice failure" role="alert">Le compte n’a pas pu être modifié. Vérifiez son état et ses missions en cours.</p>
<?php endif; ?>

<?php if (!$livreurs): ?>
    <div class="card empty">
        <h2>Aucun livreur à afficher</h2>
        <p>Les comptes livreurs apparaîtront ici une fois créés.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Liste des comptes livreurs</caption>
            <thead>
                <tr>
                    <th scope="col">Livreur</th>
                    <th scope="col">Téléphone</th>
                    <th scope="col">Compte</th>
                    <th scope="col">Missions en cours</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($livreurs as $livreur): ?>
                    <tr>
                        <td><strong><?= $e($livreur['nom']) ?></strong><small><?= $e($livreur['courriel']) ?></small></td>
                        <td><?= $e($livreur['telephone'] ?: 'Non renseigné') ?></td>
                        <td>
                            <?php if ((int) $livreur['est_actif'] === 1): ?>
                                <span class="badge">Actif</span>
                            <?php else: ?>
                                <span class="badge neutral">Inactif</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $livreur['missions_en_cours'] ?></td>
                        <td>
                            <form method="post" action="<?= $e($url('/gestion/livreurs/' . $livreur['id'] . '/etat')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="est_actif" value="<?= (int) $livreur['est_actif'] === 1 ? '0' : '1' ?>">
                                <button class="secondary" type="submit" <?= (int) $livreur['est_actif'] === 1 && (int) $livreur['missions_en_cours'] > 0 ? 'disabled' : '' ?>>
                                    <?= (int) $livreur['est_actif'] === 1 ? 'Désactiver' : 'Activer' ?>
                                </button>
                            </form>
                            <?php if ((int) $livreur['est_actif'] === 1 && (int) $livreur['missions_en_cours'] > 0): ?>
                                <small>Terminer ses missions avant désactivation.</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
