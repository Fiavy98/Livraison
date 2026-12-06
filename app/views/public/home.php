<section class="hero">
    <div><p class="eyebrow">De la collecte à la remise</p><h2>Rapprochons vos colis<br>de leur destination.</h2><p>Demandez une livraison, suivez son avancement et retrouvez chaque étape dans votre espace.</p><div class="actions"><a class="button" href="<?= $e($url('/inscription')) ?>">Créer un compte <span aria-hidden="true">↗</span></a><a class="button secondary" href="<?= $e($url('/connexion')) ?>">Se connecter</a></div></div>
    <div class="parcel-scene" aria-hidden="true"><span class="orbit orbit-one"></span><span class="orbit orbit-two"></span><div class="parcel"><span>Livraison</span><strong>De A à B.</strong><small>Avec vous à chaque étape.</small></div><span class="scene-tag">● Un suivi à chaque étape</span></div>
</section>
<div class="section-heading"><h2>Un parcours simple</h2><span>Trois espaces, un même suivi</span></div>
<section class="cards three">
    <article class="card"><span class="step-number">01</span><h3>Vous demandez</h3><p>Renseignez les adresses, le destinataire et les informations du colis.</p><a href="<?= $e($url('/client')) ?>">Découvrir l’espace client →</a></article>
    <article class="card"><span class="step-number">02</span><h3>Nous organisons</h3><p>Le gestionnaire traite la demande et affecte un livreur.</p><a href="<?= $e($url('/gestion')) ?>">Découvrir la gestion →</a></article>
    <article class="card"><span class="step-number">03</span><h3>Le livreur confirme</h3><p>Le colis avance de la collecte à sa remise au destinataire.</p><a href="<?= $e($url('/livreur/missions')) ?>">Découvrir les missions →</a></article>
</section>
