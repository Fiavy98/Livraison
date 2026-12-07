<section class="card form-card narrow">
    <h2><?= $e($row['tracking_code']) ?></h2>
    <p>
        État actuel :
        <strong><?= $e($statuses[$row['status']]) ?></strong>
    </p>
    <?php if (isset($_GET['erreur'])): ?>
        <p class="notice failure" role="alert">La mise à jour a échoué. Vérifiez l’état et les informations obligatoires.</p>
    <?php endif; ?>
    <form method="post" action="<?= $e($url('/livreur/missions/' . $row['id'] . '/maj')) ?>">
        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
        <fieldset>
            <legend>Avancement de la mission</legend>
            <label for="status">Nouvel état</label>
            <select id="status" name="status" required>
                <?php foreach ( $nextStatuses as $value ): ?>
                    <option value="<?= $e($value) ?>"><?= $e($statuses[$value]) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="note">Note de suivi</label>
            <textarea id="note" name="note"></textarea>
            <?php if (in_array('LIVREE', $nextStatuses, true)): ?>
            <div class="form-section">
                <h3>Confirmation de remise</h3>
                <p id="proof-help">Obligatoire pour déclarer le colis livré.</p>
                <label for="received">Nom de la personne ayant reçu le colis</label>
                <input id="received" name="received_by_name" aria-describedby="proof-help" />
                <label for="delivered">Date et heure de remise</label>
                <input
                    id="delivered"
                    name="delivered_at"
                    type="datetime-local"
                    aria-describedby="proof-help"
                />
            </div>
            <?php endif; ?>
            <?php if (in_array('ECHEC', $nextStatuses, true)): ?>
            <div class="form-section">
                <h3>Échec de livraison</h3>
                <label for="reason">Motif de l’échec</label>
                <textarea
                    id="reason"
                    name="failure_reason"
                    aria-describedby="failure-help"
                ></textarea>
                <p id="failure-help">Obligatoire uniquement pour l’état « Échec de livraison ».</p>
            </div>
            <?php endif; ?>
            <button type="submit">Enregistrer l’avancement</button>
        </fieldset>
    </form>
    <a href="<?= $e($url('/livreur/missions/' . $row['id'])) ?>">← Retour à la mission</a>
</section>
