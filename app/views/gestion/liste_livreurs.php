<p class="intro">Consultez les comptes livreurs et leurs missions en cours.</p>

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
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
