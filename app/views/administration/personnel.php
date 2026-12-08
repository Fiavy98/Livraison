<p class="intro">Créez les comptes gestionnaires et livreurs. Les indicateurs globaux sont accessibles dans la vue d’ensemble.</p>
<?php if (isset($_GET['succes'])): ?>
    <p class="notice success" role="status">Le compte du personnel a été enregistré.</p>
<?php elseif (isset($_GET['erreur'])): ?>
    <p class="notice failure" role="alert">Opération impossible. Vérifiez les champs, l’unicité de l’e-mail et les missions en cours.</p>
<?php endif; ?>
<section class="card form-card">
    <h2>Nouveau compte du personnel</h2>
    <?= $erreurChamp('general') ?>
    <form method="post" action="<?= $e($url('/admin/personnel')) ?>">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= $e($_SESSION['csrf_token']) ?>"
        >
        <label for="staff-name">Nom complet</label>
        <input
            id="staff-name"
            name="name"
            minlength="2"
            maxlength="100"
            required
            value="<?= $e($ancien('name', '')) ?>"
            <?= $champErreur('name') ?>
        >
            <?= $erreurChamp('name') ?>
        <label for="staff-email">Adresse e-mail</label>
        <input
            id="staff-email"
            name="email"
            type="email"
            maxlength="255"
            required
            value="<?= $e($ancien('email', '')) ?>"
            <?= $champErreur('email') ?>
        >
            <?= $erreurChamp('email') ?>
        <label for="staff-phone">Téléphone</label>
        <input
            id="staff-phone"
            name="phone"
            type="tel"
            maxlength="30"
            required
            value="<?= $e($ancien('phone', '')) ?>"
            <?= $champErreur('phone') ?>
        >
            <?= $erreurChamp('phone') ?>
        <label for="staff-role">Rôle</label>
        <select id="staff-role" name="role" required <?= $champErreur('role') ?>>
            <option value="LIVREUR" <?= (string) $ancien('role', 'LIVREUR') === (string) ("LIVREUR") ? 'selected' : '' ?>>Livreur</option>
            <option value="GESTIONNAIRE" <?= (string) $ancien('role', 'LIVREUR') === (string) ("GESTIONNAIRE") ? 'selected' : '' ?>>Gestionnaire</option>
        </select>
            <?= $erreurChamp('role') ?>
        <label for="staff-password">Mot de passe initial (8 caractères minimum)</label>
        <input
            id="staff-password"
            name="password"
            type="password"
            minlength="8"
            maxlength="72"
            autocomplete="new-password"
            required
            <?= $champErreur('password') ?>
        >
            <?= $erreurChamp('password') ?>
        <button type="submit">Créer le compte</button>
    </form>
</section>
<div class="table-wrap">
    <table>
        <caption class="sr-only">Comptes du personnel</caption>
        <thead>
            <tr>
                <th scope="col">Nom / e-mail</th>
                <th scope="col">Téléphone</th>
                <th scope="col">Rôle</th>
                <th scope="col">État</th>
                <th scope="col">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($personnel as $compte): ?>
                <tr>
                    <td>
                        <strong><?= $e($compte['nom']) ?></strong>
                        <small><?= $e($compte['courriel']) ?></small>
                    </td>
                    <td><?= $e($compte['telephone']) ?></td>
                    <td><?= $e($compte['role']) ?></td>
                    <td><span class="badge"><?= (int) $compte['est_actif'] === 1 ? 'Actif' : 'Inactif' ?></span></td>
                    <td>
                        <?php if ($compte['role'] !== 'ADMINISTRATEUR'): ?>
                            <form method="post" action="<?= $e($url('/admin/personnel/' . $compte['id'] . '/etat')) ?>">
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= $e($_SESSION['csrf_token']) ?>"
                                >
                                <input
                                    type="hidden"
                                    name="est_actif"
                                    value="<?= (int) $compte['est_actif'] === 1 ? '0' : '1' ?>"
                                >
                                <button type="submit" class="secondary"><?= (int) $compte['est_actif'] === 1 ? 'Désactiver' : 'Activer' ?></button>
                            </form>
                        <?php else: ?>
                            <span class="muted">Compte administrateur</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
