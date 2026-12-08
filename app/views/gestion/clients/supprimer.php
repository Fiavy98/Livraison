<p><a href="<?= $e($url('/gestion/clients/' . $client['id'])) ?>">← Retour à la fiche client</a></p>
<section class="card form-card">
    <h2>Supprimer <?= $e($client['nom']) ?> ?</h2>
    <p>Compte concerné : <?= $e($client['courriel']) ?>.</p>
    <?php if ($erreur !== ''): ?>
        <p class="notice failure" role="alert"><?= $e($erreur) ?></p>
    <?php endif; ?>
    <?php if ($lie): ?>
        <p class="notice failure" role="alert">Ce client possède des livraisons ou un historique. Son compte doit être conservé pour préserver ces données.</p>
    <?php else: ?>
        <p>Cette action efface définitivement le compte. Elle ne peut pas être annulée.</p>
        <form method="post" action="<?= $e($url('/gestion/clients/' . $client['id'] . '/supprimer')) ?>">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
            <label for="confirm-delete" class="confirmation-client">
                <input id="confirm-delete" name="confirmation" type="checkbox" value="oui" required>
                Je confirme la suppression de ce compte client.
            </label>
            <button type="submit">Confirmer la suppression</button>
        </form>
    <?php endif; ?>
</section>
