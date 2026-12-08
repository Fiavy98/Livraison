<section class="card form-card narrow">
    <h2>Inscription client</h2>
    <p>Préparez vos prochaines livraisons depuis un seul espace.</p>

    <?php if (isset($_GET['erreur'])): ?>
        <p class="notice failure" role="alert">
            <?php
            $messages = [
                'champs' => 'Veuillez renseigner tous les champs obligatoires.',
                'nom' => 'Le nom doit contenir au moins 2 caractères.',
                'email' => 'Adresse e-mail invalide.',
                'telephone' => 'Numéro de téléphone invalide.',
                'motdepasse' => 'Le mot de passe doit contenir au moins 8 caractères.',
                'confirmation' => 'Les deux mots de passe ne correspondent pas.',
                'email_existe' => 'Cette adresse e-mail est déjà utilisée.',
                'serveur' => 'Impossible de créer le compte pour le moment.',
            ];
            echo $e($messages[$_GET['erreur']] ?? 'Inscription impossible.');
            ?>
        </p>
    <?php endif; ?>

    <?= $erreurChamp('general') ?>

    <form method="post" action="<?= $e($url('/inscription')) ?>">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e($_SESSION['csrf_token']) ?>"
        >
        <fieldset>
            <legend>Informations personnelles</legend>
            <label for="name">Nom complet</label>
            <input
                id="name"
                name="name"
                autocomplete="name"
                minlength="2"
                maxlength="100"
                required
                value="<?= $e($ancien('name', '')) ?>"
                <?= $champErreur('name') ?>
            />
            <?= $erreurChamp('name') ?>

            <label for="email">Adresse e-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                autocomplete="email"
                maxlength="255"
                required
                value="<?= $e($ancien('email', '')) ?>"
                <?= $champErreur('email') ?>
            />
            <?= $erreurChamp('email') ?>

            <label for="phone">Téléphone</label>
            <input
                id="phone"
                name="phone"
                type="tel"
                autocomplete="tel"
                maxlength="30"
                required
                value="<?= $e($ancien('phone', '')) ?>"
                <?= $champErreur('phone') ?>
            />
            <?= $erreurChamp('phone') ?>

            <label for="password">Mot de passe</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="new-password"
                minlength="8"
                maxlength="72"
                required
                <?= $champErreur('password') ?>
            />
            <?= $erreurChamp('password') ?>

            <label for="password-confirm">Confirmer le mot de passe</label>
            <input
                id="password-confirm"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                minlength="8"
                maxlength="72"
                required
                <?= $champErreur('password_confirmation') ?>
            />
            <?= $erreurChamp('password_confirmation') ?>

            <button type="submit">Créer mon compte</button>
        </fieldset>
    </form>

    <p>Vous avez déjà un compte ?</p>
    <a href="<?= $e($url('/connexion')) ?>">Se connecter →</a>
</section>
