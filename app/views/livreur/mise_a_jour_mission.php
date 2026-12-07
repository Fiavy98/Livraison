<section class="card form-card narrow">
    <h2><?= $e($row['tracking_code']) ?></h2>
    <p>
        État actuel :
        <strong><?= $e($statuses[$row['status']]) ?></strong>
    </p>
    <form>
        <fieldset disabled>
            <legend>Avancement de la mission</legend>
            <label for="status">Nouvel état</label>
            <select id="status" name="status" required>
                <?php foreach ( $nextStatuses as $value ): ?>
                    <option value="<?= $e($value) ?>"><?= $e($statuses[$value]) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="note">Note de suivi</label>
            <textarea id="note" name="note"></textarea>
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
            <button type="submit">Enregistrer l’avancement</button>
        </fieldset>
    </form>
    <a href="<?= $e($url('/livreur/missions/' . $row['id'])) ?>">← Retour à la mission</a>
</section>
