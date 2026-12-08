<p><a href="<?= $e($url(isset($client['id']) ? '/gestion/clients/' . $client['id'] : '/gestion/clients')) ?>">← Retour</a></p>
<section class="card form-card">
    <h2><?= $creation ? 'Créer un compte client' : 'Coordonnées du client' ?></h2>
    <?php if (isset($erreurs['general'])): ?>
        <p class="notice failure" role="alert"><?= $e($erreurs['general']) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $e($url($creation ? '/gestion/clients/nouveau' : '/gestion/clients/' . $client['id'] . '/modifier')) ?>">
        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
        <label for="client-name">Nom complet</label>
        <input id="client-name" name="name" value="<?= $e($client['nom']) ?>" minlength="2" maxlength="100" required
            <?= isset($erreurs['nom']) ? 'aria-invalid="true" aria-describedby="name-error"' : '' ?>>
        <?php if (isset($erreurs['nom'])): ?>
            <p id="name-error" class="notice failure" role="alert"><?= $e($erreurs['nom']) ?></p>
        <?php endif; ?>
        <label for="client-email">Adresse e-mail</label>
        <input id="client-email" name="email" type="email" value="<?= $e($client['courriel']) ?>" maxlength="255" required
            <?= isset($erreurs['courriel']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
        <?php if (isset($erreurs['courriel'])): ?>
            <p id="email-error" class="notice failure" role="alert"><?= $e($erreurs['courriel']) ?></p>
        <?php endif; ?>
        <label for="client-phone">Téléphone</label>
        <input id="client-phone" name="phone" type="tel" value="<?= $e($client['telephone']) ?>" minlength="7" maxlength="30" required
            <?= isset($erreurs['telephone']) ? 'aria-invalid="true" aria-describedby="phone-error"' : '' ?>>
        <?php if (isset($erreurs['telephone'])): ?>
            <p id="phone-error" class="notice failure" role="alert"><?= $e($erreurs['telephone']) ?></p>
        <?php endif; ?>
        <?php if ($creation): ?>
            <label for="client-password">Mot de passe initial (8 caractères minimum)</label>
            <input id="client-password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required
                <?= isset($erreurs['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>>
            <?php if (isset($erreurs['password'])): ?>
                <p id="password-error" class="notice failure" role="alert"><?= $e($erreurs['password']) ?></p>
            <?php endif; ?>
        <?php endif; ?>
        <button type="submit"><?= $creation ? 'Créer le client' : 'Enregistrer les modifications' ?></button>
    </form>
</section>
