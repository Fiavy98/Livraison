<section class="card form-card narrow">
    <h2><?= $e($row['tracking_code']) ?></h2>
    <p><?= $e($row['pickup_address']) ?> → <?= $e($row['destination_address']) ?></p>
    <?php if ($row['status'] === 'ACCEPTEE'): ?>
        <form>
            <fieldset disabled>
                <legend>Choisir un livreur disponible</legend>
                <label for="courier">Livreur</label>
                <select id="courier" name="courier_id" required>
                    <option value="">Sélectionner un livreur</option>
                    <option value="3">Tojo R. — actif</option>
                    <option value="4">Lova M. — actif</option>
                </select>
                <button type="submit">Confirmer l’affectation</button>
            </fieldset>
        </form>
    <?php else: ?>
        <div class="notice">Seule une demande acceptée peut recevoir une affectation.</div>
    <?php endif; ?>
    <a href="<?= $e($url('/gestion/demandes/' . $row['id'])) ?>">← Retour à la demande</a>
</section>
