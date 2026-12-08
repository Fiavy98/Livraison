<section class="card form-card narrow">
    <h2>Modifier mes informations</h2>

    <?php if (isset($_GET['erreur'])): ?>
        <p class="notice failure" role="alert">
            <?= $e($_GET['erreur'] === 'email_existe' ? 'Cette adresse e-mail est déjà utilisée.' : 'Impossible d’enregistrer les modifications.') ?>
        </p>
    <?php endif; ?>

    <form method="post" action="<?= $e($url('/client/profil/modifier')) ?>">
        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
        <fieldset>
            <legend>Coordonnées</legend>
            <label for="name">Nom complet</label>
            <input id="name" name="name" value="<?= $e($utilisateur['nom'] ?? '') ?>" autocomplete="name" minlength="2" maxlength="100" required />

            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="<?= $e($utilisateur['courriel'] ?? '') ?>" autocomplete="email" maxlength="255" required />

            <label for="phone">Téléphone</label>
            <input id="phone" name="phone" type="tel" value="<?= $e($utilisateur['telephone'] ?? '') ?>" autocomplete="tel" maxlength="30" required />

            <button type="submit">Enregistrer les modifications</button>
        </fieldset>
    </form>

    <a href="<?= $e($url('/client/profil')) ?>">← Retour au profil</a>
</section>
