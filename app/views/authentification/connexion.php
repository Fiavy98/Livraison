<section class="card form-card narrow">
    <h2>Connexion</h2>
    <p>Un même compte pour accéder à l’espace correspondant à votre rôle.</p>
    <form method="post" action="<?= $e($url('/connexion')) ?>">
        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
        <fieldset>
            <legend>Vos identifiants</legend>
            <?php if (($_GET['deconnexion'] ?? '') === 'succes'): ?>
                <p class="notice success" role="status">Vous êtes déconnecté.</p>
            <?php endif; ?>
            <?php if (isset($_GET['inscription']) && $_GET['inscription'] === 'succes'): ?>
                <p class="notice success" role="status">Votre compte client a été créé avec succès.</p>
            <?php endif; ?>
            <?php if (isset($_GET['erreur'])): ?>
                <p class="notice failure" role="alert">Adresse e-mail ou mot de passe incorrect.</p>
            <?php endif; ?>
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
    <a href="<?= $e($url('/inscription')) ?>">Créer un compte client →</a>
</section>
