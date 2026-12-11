<section class="card form-card narrow">
    <h2>Nouveau mot de passe</h2>
    <p>Saisissez et confirmez votre nouveau mot de passe.</p>

    <form>
        <fieldset>
            <legend>Choisir un mot de passe</legend>

            <label for="password">Nouveau mot de passe</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="new-password"
                minlength="8"
                required
            >

            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                minlength="8"
                required
            >

            <button type="button" disabled>Enregistrer le nouveau mot de passe</button>
        </fieldset>
    </form>

    <a href="<?= $e($url('/connexion')) ?>">Retour à la connexion</a>
</section>