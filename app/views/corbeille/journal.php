<section class="card">
    <p>Actions de la corbeille uniquement. Le journal reste disponible après la purge d’une demande.</p>
    <?php if ($evenements === []): ?><p role="status">Aucune action enregistrée.</p><?php else: ?>
        <div class="table-wrap"><table>
            <caption>Historique des suppressions et restaurations</caption>
            <thead><tr><th scope="col">Date</th><th scope="col">Action</th><th scope="col">Suivi</th><th scope="col">Auteur</th></tr></thead>
            <tbody><?php foreach ($evenements as $evenement): ?>
                <tr><td><?= $e($evenement['date_action']) ?></td><td><?= $e([
                    'mise_corbeille' => 'Mise à la corbeille', 'restauration' => 'Restauration',
                    'suppression_definitive' => 'Suppression définitive',
                ][$evenement['action']]) ?></td><td><?= $e($evenement['code_suivi']) ?></td>
                    <td><?= $e($evenement['nom'] ?? 'Compte supprimé') ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
    <nav class="actions" aria-label="Pages du journal">
        <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Précédent</a><?php endif; ?>
        <span>Page <?= $page ?> sur <?= $pages ?></span>
        <?php if ($page < $pages): ?><a href="?page=<?= $page + 1 ?>">Suivant</a><?php endif; ?>
    </nav>
</section>
