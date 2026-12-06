<section class="card form-card narrow">
    <h2>Mes informations personnelles</h2>
    <p>Exemple de profil client.</p>
    <form>
        <fieldset disabled>
            <legend>Coordonnées</legend>
            <label for="name">Nom complet</label>
            <input id="name" name="name" value="Aina Rakoto" autocomplete="name" required />
            <label for="email">Adresse e-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                value="aina@example.test"
                autocomplete="email"
                required
            />
            <label for="phone">Téléphone</label>
            <input
                id="phone"
                name="phone"
                type="tel"
                value="034 00 000 01"
                autocomplete="tel"
                required
            />
            <label for="address">Adresse de collecte par défaut</label>
            <textarea id="address" name="default_address" autocomplete="street-address">
12, rue des Jasmins, Analakely</textarea>
            <button type="submit">Enregistrer les modifications</button>
        </fieldset>
    </form>
</section>
