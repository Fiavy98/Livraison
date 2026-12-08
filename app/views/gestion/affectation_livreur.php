<section class="card form-card narrow">
    <h2><?= $e($row['tracking_code']) ?></h2>
    <p><?= $e($row['pickup_address']) ?> → <?= $e($row['destination_address']) ?></p>
    <?php if ($row['status'] === 'ACCEPTEE'): ?>
        <?php
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        ?>

        <?php if (isset($_GET['erreur'])): ?>
            <p class="notice failure" role="alert">
                L’affectation a échoué. Vérifiez la demande et le livreur.
            </p>
        <?php endif; ?>

        <?= $erreurChamp('general') ?>

        <form method="post" action="<?= $e($url('/gestion/demandes/' . $row['id'] . '/affecter')) ?>">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= $e($_SESSION['csrf_token']) ?>"
            >
            <fieldset>
                <legend>Choisir un livreur disponible</legend>
                <label for="courier">Livreur</label>
                <select id="courier" name="courier_id" required <?= $champErreur('courier_id') ?>>
                    <option value="" <?= (string) $ancien('courier_id', '') === (string) ("") ? 'selected' : '' ?>>Sélectionner un livreur</option>
                    <?php foreach ($livreurs as $livreur): ?>
                        <option value="<?= $e($livreur['id']) ?>" <?= (string) $ancien('courier_id', '') === (string) ($livreur['id']) ? 'selected' : '' ?>><?= $e($livreur['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?= $erreurChamp('courier_id') ?>
                <button type="submit">Confirmer l’affectation</button>
            </fieldset>
        </form>
    <?php else: ?>
        <div class="notice">Seule une demande acceptée peut recevoir une affectation.</div>
    <?php endif; ?>
    <a href="<?= $e($url('/gestion/demandes/' . $row['id'])) ?>">← Retour à la demande</a>
</section>
