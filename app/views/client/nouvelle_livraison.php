<section class="card form-card">
    <h2>Où allons-nous ?</h2>

    <?php if (isset($_GET['erreur'])): ?>
        <p class="notice failure" role="alert">
            <?= $e($_GET['erreur'] === 'poids' ? 'Le poids doit être supérieur à zéro.' : 'Veuillez vérifier les champs obligatoires.') ?>
        </p>
    <?php endif; ?>

    <form method="post" action="<?= $e($url('/client/livraisons/nouvelle')) ?>">
        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
        <fieldset>
            <legend>Le trajet</legend>
            <div class="cards two">
                <div>
                    <label for="pickup">Adresse de collecte *</label>
                    <textarea id="pickup" name="pickup_address" maxlength="500" required></textarea>
                </div>
                <div>
                    <label for="destination">Adresse de destination *</label>
                    <textarea id="destination" name="destination_address" maxlength="500" required></textarea>
                </div>
            </div>

            <h3>Le destinataire</h3>
            <div class="cards two">
                <div>
                    <label for="recipient">Nom complet *</label>
                    <input id="recipient" name="recipient_name" maxlength="100" required />
                </div>
                <div>
                    <label for="phone">Téléphone *</label>
                    <input id="phone" name="recipient_phone" type="tel" maxlength="30" required />
                </div>
            </div>

            <h3>Le colis</h3>
            <label for="description">Description du colis *</label>
            <textarea id="description" name="package_description" maxlength="1000" required></textarea>

            <label for="weight">Poids estimé (kg)</label>
            <input id="weight" name="weight" type="number" min="0.01" step="0.01" />

            <label for="desired_date">Date souhaitée</label>
            <input id="desired_date" name="desired_date" type="date" />

            <label for="comment">Commentaire</label>
            <textarea id="comment" name="comment" maxlength="500"></textarea>

            <p>Le numéro de suivi sera généré automatiquement.</p>
            <button type="submit">Envoyer ma demande</button>
        </fieldset>
    </form>
    <a href="<?= $e($url('/client/livraisons')) ?>">Retour à mes livraisons</a>
</section>
