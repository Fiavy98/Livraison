<section class="card form-card">
    <h2>Où allons-nous ?</h2>
    <p>Les champs marqués d’un astérisque seront obligatoires.</p>
    <form>
        <fieldset disabled>
            <legend>Le trajet</legend>
            <div class="cards two">
                <div>
                    <label for="pickup">Adresse de collecte *</label>
                    <textarea id="pickup" name="pickup_address" required></textarea>
                </div>
                <div>
                    <label for="destination">Adresse de destination *</label>
                    <textarea id="destination" name="destination_address" required></textarea>
                </div>
            </div>
            <h3>Le destinataire</h3>
            <div class="cards two">
                <div>
                    <label for="recipient">Nom complet *</label>
                    <input id="recipient" name="recipient_name" required />
                </div>
                <div>
                    <label for="phone">Téléphone *</label>
                    <input id="phone" name="recipient_phone" type="tel" required />
                </div>
            </div>
            <h3>Le colis</h3>
            <label for="description">Description du colis *</label>
            <textarea id="description" name="package_description" required></textarea>
            <label for="weight">Poids estimé (kg)</label>
            <input id="weight" name="weight" type="number" min="0.01" step="0.01" />
            <p>
                Le numéro de suivi sera généré automatiquement. Le gestionnaire choisira le livreur.
            </p>
            <button type="submit">Envoyer ma demande</button>
        </fieldset>
    </form>
    <a href="<?= $e($url('/client/livraisons')) ?>">Retour à mes livraisons</a>
</section>
