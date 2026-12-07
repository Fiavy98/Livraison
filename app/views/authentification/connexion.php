<section class="card form-card narrow">
    <h2>Connexion</h2>
    <p>Un même compte pour accéder à l’espace correspondant à votre rôle.</p>
    <form>
        <fieldset disabled>
            <legend>Vos identifiants</legend>
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" required />
            <label for="password">Mot de passe</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
            />
            <button type="submit">Se connecter</button>
        </fieldset>
    </form>
    <p class="muted">Formulaire de présentation. La connexion sera développée ensuite.</p>
    <a href="<?= $e($url('/inscription')) ?>">Créer un compte client →</a>
</section>
