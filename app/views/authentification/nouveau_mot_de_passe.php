<section class="card form-card narrow">
    <h2>Nouveau mot de passe</h2>

    <?php if (($_GET['erreur'] ?? '') === 'jeton' || empty($jetonValide)): ?>
        <p class="notice failure" role="alert">
            Ce lien de réinitialisation est invalide ou a expiré.
        </p>
        <a href="<?= $e($url('/mot-de-passe-oublie')) ?>">Demander un nouveau lien</a>
    <?php else: ?>
        <?php if (($_GET['erreur'] ?? '') === 'motdepasse'): ?>
            <p class="notice failure" role="alert">Le mot de passe doit contenir au moins 8 caractères et au plus 72 octets.</p>
        <?php elseif (($_GET['erreur'] ?? '') === 'confirmation'): ?>
            <p class="notice failure" role="alert">Les mots de passe ne correspondent pas.</p>
        <?php elseif (($_GET['erreur'] ?? '') === 'serveur'): ?>
            <p class="notice failure" role="alert">Une erreur est survenue. Veuillez réessayer.</p>
        <?php endif; ?>

        <p>Saisissez et confirmez votre nouveau mot de passe.</p>
        <form method="post" action="<?= $e($url('/nouveau-mot-de-passe')) ?>">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="jeton" value="<?= $e($jeton) ?>">

            <fieldset>
                <legend>Choisir un mot de passe</legend>
                <label for="password">Nouveau mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>

                <label for="password_confirmation">Confirmer le mot de passe</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>

                <button type="submit">Enregistrer le nouveau mot de passe</button>
            </fieldset>
        </form>
    <?php endif; ?>
</section>
