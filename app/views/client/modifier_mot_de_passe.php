<section class="card form-card narrow">
    <h2>Modifier mon mot de passe</h2>

    <?php if (isset($_GET['erreur'])): ?>
        <p class="notice failure" role="alert">Mot de passe actuel incorrect ou nouvelles informations invalides.</p>
    <?php endif; ?>

    <?= $erreurChamp('general') ?>

    <form method="post" action="<?= $e($url('/client/mot-de-passe')) ?>">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e($_SESSION['csrf_token']) ?>"
        >
        <fieldset>
            <legend>Sécurité</legend>
            <label for="current-password">Mot de passe actuel</label>
            <input
                id="current-password"
                name="current_password"
                type="password"
                autocomplete="current-password"
                required
                <?= $champErreur('current_password') ?>
            />
            <?= $erreurChamp('current_password') ?>

            <label for="new-password">Nouveau mot de passe</label>
            <input
                id="new-password"
                name="new_password"
                type="password"
                autocomplete="new-password"
                minlength="8"
                maxlength="72"
                required
                <?= $champErreur('new_password') ?>
            />
            <?= $erreurChamp('new_password') ?>

            <label for="confirm-password">Confirmer le nouveau mot de passe</label>
            <input
                id="confirm-password"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                minlength="8"
                maxlength="72"
                required
                <?= $champErreur('password_confirmation') ?>
            />
            <?= $erreurChamp('password_confirmation') ?>

            <button type="submit">Modifier le mot de passe</button>
        </fieldset>
    </form>

    <a href="<?= $e($url('/client/profil')) ?>">← Retour au profil</a>
</section>
