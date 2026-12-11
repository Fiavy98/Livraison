<section class="card form-card narrow forgot-password">
    <h2>Mot de passe oublié</h2>

    <?php if (($_GET['demande'] ?? '') === 'envoyee'): ?>
        <p class="notice success" role="status">
            Si cette adresse correspond à un compte, un lien de réinitialisation vous sera envoyé.
        </p>
          <a href="<?= $e($url('/nouveau-mot-de-passe')) ?>">
             Saisir un nouveau mot de passe
          </a><br>
    <?php elseif (($_GET['erreur'] ?? '') === 'email'): ?>
        <p class="notice failure" role="alert">
            Veuillez saisir une adresse e-mail valide.
        </p>
    <?php else: ?>
        <p class="forgot-password__intro">
            Saisissez l’adresse e-mail associée à votre compte.
        </p>

        <form
            class="forgot-password__form"
            method="post"
            action="<?= $e($url('/mot-de-passe-oublie')) ?>"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= $e($_SESSION['csrf_token']) ?>"
            >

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

                <button type="submit">Envoyer le lien</button>
            </fieldset>
        </form>
    <?php endif; ?>

    <a class="forgot-password__back" href="<?= $e($url('/connexion')) ?>">
        Retour à la connexion
    </a>
</section>