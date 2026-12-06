<section class="hero">
    <div class="hero-copy"><p class="eyebrow"><span aria-hidden="true">↗</span> Le mouvement, en toute simplicité</p><h2>Vos colis.<br>Notre chemin.<br><em>Votre tranquillité.</em></h2><p>Une demande, un livreur, un suivi clair. Gardez une longueur d’avance sur vos livraisons, de la collecte à la remise.</p><div class="actions"><a class="button" href="<?= $e($url('/inscription')) ?>">Commencer <span aria-hidden="true">↗</span></a><a class="button secondary" href="<?= $e($url('/connexion')) ?>">Se connecter</a></div><div class="hero-benefits"><span>✓ Suivi à chaque étape</span><span>✓ Tout dans votre espace</span></div></div>
    <div class="journey-art" aria-label="Illustration du suivi d’une livraison fictive">
        <div class="map-label"><span class="live-dot" aria-hidden="true"></span> UN TRAJET, UN LIEN</div>
        <svg class="route-map" viewBox="0 0 420 370" fill="none" aria-hidden="true">
            <path d="M0 65H420M0 155H420M0 255H420M78 0V370M195 0V370M320 0V370" stroke="#dce3df" stroke-width="20"/>
            <path d="M0 65H420M0 155H420M0 255H420M78 0V370M195 0V370M320 0V370" stroke="#fff" stroke-width="16"/>
            <path d="M-20 370L420 5" stroke="#dce3df" stroke-width="28"/><path d="M-20 370L420 5" stroke="#fff" stroke-width="24"/>
            <path d="M78 255V155H195V65H320" stroke="#213e43" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="1 11"/>
            <circle cx="78" cy="255" r="20" fill="#213e43" fill-opacity=".1"/><circle cx="78" cy="255" r="10" fill="#213e43" stroke="white" stroke-width="4"/>
            <circle cx="320" cy="65" r="26" fill="#ed784c" fill-opacity=".15"/><circle cx="320" cy="65" r="13" fill="#ed784c" stroke="white" stroke-width="5"/>
            <rect x="174" y="132" width="44" height="44" rx="14" fill="#213e43" transform="rotate(-12 196 154)"/><path d="m185 151 11-6 11 6v12l-11 6-11-6v-12Zm0 0 11 6 11-6m-11 6v12m-5-21 11 6" stroke="white" stroke-width="1.8" stroke-linejoin="round"/>
        </svg>
        <span class="map-place pickup-place">Collecte</span><span class="map-place destination-place">Destination</span>
        <div class="tracking-card"><div class="tracking-icon" aria-hidden="true">↗</div><div><small>VOTRE COLIS EST EN ROUTE</small><strong>Chaque étape, à portée de main.</strong><span class="tracking-progress" aria-hidden="true"><i></i><i></i><i></i><i></i></span></div><span class="tracking-check" aria-hidden="true">✓</span></div>
        <span class="illustration-caption">Illustration du suivi · données d’exemple</span>
    </div>
</section>
<div class="section-heading"><h2>Un parcours simple</h2><span>Trois espaces, un même suivi</span></div>
<section class="cards three journey-steps">
    <article class="card"><span class="step-number">01</span><h3>Vous demandez</h3><p>Renseignez les adresses, le destinataire et les informations du colis.</p><a href="<?= $e($url('/client')) ?>">Découvrir l’espace client →</a></article>
    <article class="card"><span class="step-number">02</span><h3>Nous organisons</h3><p>Le gestionnaire traite la demande et affecte un livreur.</p><a href="<?= $e($url('/gestion')) ?>">Découvrir la gestion →</a></article>
    <article class="card"><span class="step-number">03</span><h3>Le livreur confirme</h3><p>Le colis avance de la collecte à sa remise au destinataire.</p><a href="<?= $e($url('/livreur/missions')) ?>">Découvrir les missions →</a></article>
</section>
