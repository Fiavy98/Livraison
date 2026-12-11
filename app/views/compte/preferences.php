<?php if ($preferencesSauvees): ?><p class="notice success" role="status"><?= $e($t('Préférences enregistrées.')) ?></p><?php endif; ?>
<?php if ($erreurPreferences !== ''): ?><p class="notice failure" role="alert"><?= $e($t($erreurPreferences)) ?></p><?php endif; ?>
<section class="card">
    <form method="post" action="<?= $e($url('/compte/preferences')) ?>">
        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
        <div>
            <label for="langue"><?= $e($t('Langue')) ?></label>
            <select name="langue" id="langue" required>
                <option value="fr" <?= $options['langue'] === 'fr' ? 'selected' : '' ?>>Français</option>
                <option value="en" <?= $options['langue'] === 'en' ? 'selected' : '' ?>>English</option>
            </select>
        </div>
        <div>
            <label for="notifications"><?= $e($t('Notifications du tableau de bord')) ?></label>
            <select name="notifications" id="notifications" required>
                <option value="1" <?= (int) $options['notifications'] === 1 ? 'selected' : '' ?>><?= $e($t('Activées')) ?></option>
                <option value="0" <?= (int) $options['notifications'] === 0 ? 'selected' : '' ?>><?= $e($t('Désactivées')) ?></option>
            </select>
        </div>
        <p><?= $e($t('Les alertes facultatives peuvent être masquées. Les erreurs et les confirmations restent visibles.')) ?></p>
        <button type="submit"><?= $e($t('Enregistrer')) ?></button>
    </form>
</section>
