<section class="card form-card narrow">
    <h2>Connexion</h2>
    <p>Un même compte pour accéder à l’espace correspondant à votre rôle.</p>
    <div class="notice" aria-label="Comptes de démonstration">
        <strong>Comptes de démonstration</strong>
        <ul>
            <li><code>client2@test.mg</code> — Client</li>
            <li><code>livreur@test.mg</code> — Livreur</li>
            <li><code>gestionnaire@test.mg</code> — Gestionnaire</li>
            <li><code>admin@test.mg</code> — Administrateur</li>
        </ul>
        <span>Mot de passe : <code>Test1234</code></span>
    </div>
    <?= $erreurChamp('general') ?>
    <form method="post" action="<?= $e($url('/connexion')) ?>">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e($_SESSION['csrf_token']) ?>"
        >
        <fieldset>
            <legend>Vos identifiants</legend>
            <?php if (($_GET['deconnexion'] ?? '') === 'succes'): ?>
                <p class="notice success" role="status">Vous êtes déconnecté.</p>
            <?php endif; ?>
            <?php if (($_GET['motdepasse'] ?? '') === 'modifie'): ?>
                <p class="notice success" role="status">Votre mot de passe a été modifié.</p>
            <?php endif; ?>
            <?php if (isset($_GET['inscription']) && $_GET['inscription'] === 'succes'): ?>
                <p class="notice success" role="status">Votre compte client a été créé avec succès.</p>
            <?php endif; ?>
            <?php if (isset($_GET['erreur'])): ?>
                <?php if ($_GET['erreur'] === 'verrouille'): ?>
                    <?php $attente = max(1, (int) ($_GET['attente'] ?? 300)); ?>
                    <p class="notice failure" role="alert">
                        Trop de tentatives de connexion refusées. Réessayez dans <?= $e((string) ceil($attente / 60)) ?> minute(s).
                    </p>
                <?php else: ?>
                    <p class="notice failure" role="alert">
                        Adresse e-mail ou mot de passe incorrect.
                        <?php if (in_array((int) ($_GET['restantes'] ?? 0), [1, 2], true)): ?>
                            Il vous reste <?= (int) $_GET['restantes'] ?> tentative(s).
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
            <label for="email">Adresse e-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                autocomplete="email"
                required
                value="<?= $e($ancien('email', '')) ?>"
                <?= $champErreur('email') ?>
            />
            <?= $erreurChamp('email') ?>
            <label for="password">Mot de passe</label>
            <input
                id="password"
                name="password"
                type="password"
                value="Test1234"
                autocomplete="current-password"
                required
                <?= $champErreur('password') ?>
            />
            <?= $erreurChamp('password') ?>
            <button type="submit">Se connecter</button>
            <p>
                <a href="<?= $e($url('/mot-de-passe-oublie')) ?>">
                    Mot de passe oublié ?
               </a>
            </p>
        </fieldset>
    </form>
    <a href="<?= $e($url('/inscription')) ?>">Créer un compte client →</a>
</section>
