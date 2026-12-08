<section class="card form-card narrow">
    <h2><?= $e($row['tracking_code']) ?></h2>
    <p>
        État actuel :
        <strong><?= $e($statuses[$row['status']]) ?></strong>
    </p>
    <?php if (isset($_GET['erreur'])): ?>
        <p class="notice failure" role="alert">La mise à jour a échoué. Vérifiez l’état et les informations obligatoires.</p>
    <?php endif; ?>
    <?= $erreurChamp('general') ?>
    <form method="post" action="<?= $e($url('/livreur/missions/' . $row['id'] . '/maj')) ?>">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e($_SESSION['csrf_token']) ?>"
        >
        <fieldset>
            <legend>Avancement de la mission</legend>
            <label for="status">Nouvel état</label>
            <select id="status" name="status" required <?= $champErreur('status') ?>>
                <?php foreach ( $nextStatuses as $value ): ?>
                    <option value="<?= $e($value) ?>" <?= (string) $ancien('status', $nextStatuses[0] ?? '') === (string) ($value) ? 'selected' : '' ?>><?= $e($statuses[$value]) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $erreurChamp('status') ?>
            <label for="note">Note de suivi</label>
            <textarea id="note" name="note" <?= $champErreur('note') ?>><?= $e($ancien('note', '')) ?></textarea>
            <?= $erreurChamp('note') ?>
            <?php if (in_array('LIVREE', $nextStatuses, true)): ?>
            <div class="form-section">
                <h3>Confirmation de remise</h3>
                <p id="proof-help">Obligatoire pour déclarer le colis livré.</p>
                <label for="received">Nom de la personne ayant reçu le colis</label>
                <input
                    id="received"
                    name="received_by_name"
                    value="<?= $e($ancien('received_by_name', '')) ?>"
                    <?= $champErreur('received_by_name', "proof-help") ?>
                />
            <?= $erreurChamp('received_by_name') ?>
                <label for="delivered">Date et heure de remise</label>
                <input
                    id="delivered"
                    name="delivered_at"
                    type="datetime-local"
                    value="<?= $e($ancien('delivered_at', '')) ?>"
                    <?= $champErreur('delivered_at', "proof-help") ?>
                />
            <?= $erreurChamp('delivered_at') ?>
            </div>
            <?php endif; ?>
            <?php if (in_array('ECHEC', $nextStatuses, true)): ?>
            <div class="form-section">
                <h3>Échec de livraison</h3>
                <label for="reason">Motif de l’échec</label>
                <textarea
                    id="reason"
                    name="failure_reason" <?= $champErreur('failure_reason', "failure-help") ?>><?= $e($ancien('failure_reason', '')) ?></textarea>
            <?= $erreurChamp('failure_reason') ?>
                <p id="failure-help">Obligatoire uniquement pour l’état « Échec de livraison ».</p>
            </div>
            <?php endif; ?>
            <button type="submit">Enregistrer l’avancement</button>
        </fieldset>
    </form>
    <a href="<?= $e($url('/livreur/missions/' . $row['id'])) ?>">← Retour à la mission</a>
</section>
