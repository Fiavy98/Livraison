<section class="card form-card narrow forgot-password">
    <h2>Mot de passe oublié</h2>

    <?php if (($_GET['demande'] ?? '') === 'envoyee'): ?>
        <p class="notice success" role="status">Si un compte actif correspond à cette adresse, un lien de réinitialisation a été préparé.</p>
    <?php elseif (($_GET['erreur'] ?? '') === 'email'): ?>
        <p class="notice failure" role="alert">Veuillez saisir une adresse e-mail valide.</p>
    <?php elseif (($_GET['erreur'] ?? '') === 'serveur'): ?>
        <p class="notice failure" role="alert">Une erreur est survenue. Veuillez réessayer.</p>
    <?php endif; ?>

    <?php if (($_GET['demande'] ?? '') === 'confirmation' && !empty($_SESSION['email_reinitialisation'])): ?>
        <p class="notice success" role="status">Confirmez la demande d’envoi du lien de réinitialisation.</p>
        <form method="post" action="<?= $e($url('/mot-de-passe-oublie/envoyer')) ?>">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <button type="submit">Envoyer le lien</button>
        </form>
    <?php elseif (($_GET['demande'] ?? '') !== 'envoyee'): ?>
        <p class="forgot-password__intro">Saisissez l’adresse e-mail associée à votre compte.</p>
        <form method="post" action="<?= $e($url('/mot-de-passe-oublie')) ?>">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <fieldset>
                <legend>Réinitialisation du mot de passe</legend>
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" required>
                <button type="submit">Continuer</button>
            </fieldset>
        </form>
    <?php endif; ?>

    <a class="forgot-password__back" href="<?= $e($url('/connexion')) ?>">Retour à la connexion</a>
</section>
