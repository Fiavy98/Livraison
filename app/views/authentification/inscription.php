<section class="card form-card narrow">
    <h2>Inscription client</h2>
    <p>Préparez vos prochaines livraisons depuis un seul espace.</p>
    <form>
        <fieldset disabled>
            <legend>Informations personnelles</legend>
            <label for="name">Nom complet</label>
            <input id="name" name="name" autocomplete="name" required />
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" required />
            <label for="phone">Téléphone</label>
            <input id="phone" name="phone" type="tel" autocomplete="tel" required />
            <label for="password">Mot de passe</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="new-password"
                required
            />
            <label for="password-confirm">Confirmer le mot de passe</label>
            <input
                id="password-confirm"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
            />
            <button type="submit">Créer mon compte</button>
        </fieldset>
    </form>
    <a href="<?= $e($url('/connexion')) ?>">J’ai déjà un compte →</a>
</section>
