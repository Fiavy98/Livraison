<section class="card">
    <h2>Mes informations personnelles</h2>

    <?php if (isset($_GET['profil']) && $_GET['profil'] === 'succes'): ?>
        <p class="notice success" role="status">Votre profil a été mis à jour.</p>
    <?php elseif (isset($_GET['motdepasse']) && $_GET['motdepasse'] === 'succes'): ?>
        <p class="notice success" role="status">Votre mot de passe a été modifié.</p>
    <?php endif; ?>

    <dl class="profile-details">
        <dt>Nom complet</dt>
        <dd><?= $e($utilisateur['nom'] ?? '') ?></dd>

        <dt>Adresse e-mail</dt>
        <dd><?= $e($utilisateur['courriel'] ?? '') ?></dd>

        <dt>Téléphone</dt>
        <dd><?= $e($utilisateur['telephone'] ?? '') ?></dd>
    </dl>

    <div class="actions">
        <a class="button" href="<?= $e($url('/client/profil/modifier')) ?>">Modifier mes informations</a>
        <a class="button secondary" href="<?= $e($url('/client/mot-de-passe')) ?>">Modifier mon mot de passe</a>
    </div>
</section>
