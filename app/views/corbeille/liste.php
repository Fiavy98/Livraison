<?php if ($succes): ?><p class="notice success" role="status">Action effectuée.</p><?php endif; ?>
<?php if ($erreur !== ''): ?>
    <p class="notice failure" role="alert">Action impossible. Vérifiez que la demande est encore dans la corbeille et que le client est actif.</p>
<?php endif; ?>
<section class="card">
    <p>Les demandes en attente supprimées restent ici jusqu’à leur restauration ou leur purge par un administrateur.</p>
    <p>La restauration conserve l’historique. Elle ne réactive aucun compte et ne recrée aucune mission. Aucune purge automatique.</p>
    <?php if ($elements === []): ?>
        <p role="status">La corbeille est vide.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <caption>Demandes supprimées</caption>
            <thead><tr><th scope="col">Suivi</th><th scope="col">Supprimée le</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($elements as $element): ?>
                    <tr>
                        <td><?= $e($element['code_suivi']) ?></td>
                        <td><?= $e($element['deleted_at']) ?></td>
                        <td>
                            <form method="post" action="<?= $e($url('/corbeille/' . $element['id'] . '/restaurer')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
                                <button type="submit">Restaurer</button>
                            </form>
                            <?php if ($administrateur): ?>
                                <form method="post" action="<?= $e($url('/corbeille/' . $element['id'] . '/purger')) ?>"
                                    data-confirm="Supprimer définitivement cette demande et son historique ?">
                                    <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
                                    <label><input type="checkbox" name="confirmation" value="oui" required> Je confirme la suppression définitive.</label>
                                    <button type="submit" class="danger">Supprimer définitivement</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <nav class="actions" aria-label="Pages de la corbeille">
        <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Précédent</a><?php endif; ?>
        <span>Page <?= $page ?> sur <?= $pages ?></span>
        <?php if ($page < $pages): ?><a href="?page=<?= $page + 1 ?>">Suivant</a><?php endif; ?>
    </nav>
</section>
