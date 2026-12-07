<?php $messages = [
    403 => 'Vous ne disposez pas des droits nécessaires pour accéder à cette page.',
    404 => 'Cette page ou cette livraison est introuvable. Vérifiez l’adresse ou revenez à l’accueil.',
    500 => 'Le service rencontre un problème. Réessayez dans quelques instants.',
]; ?>
<section class="card error-page">
    <span class="error-code"><?= $code ?></span>
    <h2><?= $e($title) ?></h2>
    <p><?= $e($messages[$code]) ?></p>
    <a class="button" href="<?= $e($url('/')) ?>">Retour à l’accueil</a>
</section>
