<section class="card form-card narrow forgot-password">
    <h2>Mot de passe oublié</h2>

    <?php if (($_GET['demande'] ?? '') === 'envoyee'): ?>
        <p class="notice success" role="status">Le lien de réinitialisation est prêt.</p>
        <?php if (!empty($_SESSION['jeton_reinitialisation_lien'])): ?>
            <p>
                <a href="<?= $e($url('/nouveau-mot-de-passe?jeton=' . rawurlencode($_SESSION['jeton_reinitialisation_lien']))) ?>">
                    Ouvrir la page de nouveau mot de passe
                </a>
            </p>
        <?php endif; ?>
    <?php elseif (($_GET['erreur'] ?? '') === 'introuvable'): ?>
        <p class="notice failure" role="alert">Aucun compte trouvé pour cette adresse e-mail.</p>
    <?php elseif (($_GET['erreur'] ?? '') === 'email'): ?>
        <p class="notice failure" role="alert">Veuillez saisir une adresse e-mail valide.</p>
    <?php elseif (($_GET['erreur'] ?? '') === 'serveur'): ?>
        <p class="notice failure" role="alert">Une erreur est survenue. Veuillez réessayer.</p>
    <?php endif; ?>

    <?php if (($_GET['compte'] ?? '') === 'trouve' && !empty($_SESSION['email_reinitialisation'])): ?>
        <p class="notice success" role="status">Compte trouvé.</p>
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
