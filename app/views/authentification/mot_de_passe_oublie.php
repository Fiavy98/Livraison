<section class="card form-card narrow forgot-password">
    <h2>Mot de passe oublié</h2>
    <p class="forgot-password__intro">
        Saisissez l’adresse e-mail associée à votre compte.
    </p>

    <form class="forgot-password__form">
        <fieldset>
            <legend>Réinitialisation du mot de passe</legend>

            <label for="email">Adresse e-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                autocomplete="email"
                required
            >

            <button type="button" disabled>Envoyer le lien</button>
        </fieldset>
    </form>

    <p class="forgot-password__info">
        L’envoi du lien de réinitialisation n’est pas encore activé.
    </p>

    <a class="forgot-password__back" href="<?= $e($url('/connexion')) ?>">
        Retour à la connexion
    </a>
</section>