<section id="etat-reseau" class="notice failure" hidden aria-label="<?= $e($t('Connexion réseau')) ?>"
    data-offline="<?= $e($t('Vous êtes hors ligne. Vos saisies restent dans cette page.')) ?>"
    data-reconnected="<?= $e($t('Connexion rétablie. Vous pouvez réessayer ; rien ne sera renvoyé automatiquement.')) ?>"
    data-uncertain="<?= $e($t('Aucune confirmation reçue. Vos saisies sont conservées ici. Réessayez avec le même formulaire.')) ?>"
    data-forbidden="<?= $e($t('Accès refusé ou session expirée. Reconnectez-vous avant de poursuivre.')) ?>"
    data-refused="<?= $e($t('Le serveur a refusé cet envoi. Vérifiez les informations avant de réessayer.')) ?>"
    data-sending="<?= $e($t('Envoi en cours…')) ?>">
    <p data-reseau-message role="status" aria-live="polite"></p>
    <button type="button" data-reseau-reessayer hidden><?= $e($t('Réessayer')) ?></button>
    <p class="muted"><?= $e($t('Gardez cette page ouverte : aucun brouillon ni mot de passe n’est enregistré dans le navigateur.')) ?></p>
</section>
