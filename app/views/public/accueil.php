<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">
            <span class="hero-dot" aria-hidden="true"></span>
            DU PREMIER AU DERNIER KILOMÈTRE
        </p>
        <h2>
            Le bon colis.
            <br />
            Au bon endroit.
            <br />
            <em>Tout simplement.</em>
        </h2>
        <p class="hero-description">
            La livraison qui vous rapproche. Demandez, organisez et suivez vos colis dans un espace
            pensé pour avancer.
        </p>
        <div class="actions">
            <a class="button" href="<?= $e($url('/inscription')) ?>">
                C’est parti
                <span aria-hidden="true">↗</span>
            </a>
            <a class="hero-link" href="<?= $e($url('/connexion')) ?>">
                J’ai déjà un compte
                <span aria-hidden="true">→</span>
            </a>
        </div>
        <div class="hero-bottom">
            <span class="hero-bottom-icon" aria-hidden="true">◎</span>
            <span>
                Un trajet. Des étapes claires.
                <br />
                <strong>Vous gardez le fil.</strong>
            </span>
        </div>
    </div>
    <div
        class="shipment-visual"
        role="img"
        aria-label="Illustration d’un colis et de son parcours, de la collecte à la remise"
    >
        <span class="visual-coordinate" aria-hidden="true">DÉPART → DESTINATION</span>
        <svg class="parcel-art" viewBox="0 0 480 460" fill="none" aria-hidden="true">
            <defs>
                <pattern id="map-grid" width="40" height="40" patternUnits="userSpaceOnUse">
                    <path d="M40 0H0V40" stroke="#ffffff" stroke-opacity=".05" />
                </pattern>
                <linearGradient
                    id="box-top"
                    x1="140"
                    y1="120"
                    x2="350"
                    y2="240"
                    gradientUnits="userSpaceOnUse"
                >
                    <stop stop-color="#ffc38a" />
                    <stop offset="1" stop-color="#f68d57" />
                </linearGradient>
                <linearGradient
                    id="box-front"
                    x1="140"
                    y1="210"
                    x2="280"
                    y2="370"
                    gradientUnits="userSpaceOnUse"
                >
                    <stop stop-color="#f7a56c" />
                    <stop offset="1" stop-color="#df7243" />
                </linearGradient>
                <linearGradient
                    id="box-side"
                    x1="350"
                    y1="200"
                    x2="260"
                    y2="360"
                    gradientUnits="userSpaceOnUse"
                >
                    <stop stop-color="#dc7549" />
                    <stop offset="1" stop-color="#b55232" />
                </linearGradient>
                <radialGradient id="floor-glow">
                    <stop stop-color="#ff9059" stop-opacity=".22" />
                    <stop offset="1" stop-color="#ff9059" stop-opacity="0" />
                </radialGradient>
            </defs>
            <rect width="480" height="460" fill="url(#map-grid)" />
            <ellipse cx="245" cy="350" rx="220" ry="100" fill="url(#floor-glow)" />
            <ellipse cx="245" cy="350" rx="175" ry="60" stroke="#76819a" stroke-opacity=".23" />
            <ellipse cx="245" cy="350" rx="212" ry="79" stroke="#76819a" stroke-opacity=".12" />
            <path
                d="M39 285C39 196 120 222 120 149S285 76 352 103 422 173 414 235"
                stroke="#8391a6"
                stroke-opacity=".6"
                stroke-width="2"
                stroke-dasharray="5 9"
            />
            <circle cx="39" cy="285" r="8" fill="#ff9059" />
            <circle cx="39" cy="285" r="17" stroke="#ff9059" stroke-opacity=".3" />
            <circle cx="414" cy="235" r="8" fill="#c6decf" />
            <circle cx="414" cy="235" r="17" stroke="#c6decf" stroke-opacity=".3" />
            <path d="m133 192 121-65 113 63-122 68-112-66Z" fill="url(#box-top)" />
            <path d="m133 192 112 66v121l-112-69V192Z" fill="url(#box-front)" />
            <path d="m245 258 122-68v118l-122 71V258Z" fill="url(#box-side)" />
            <path d="m184 165 29-16 115 64-30 17-114-65Z" fill="#ffe1b7" />
            <path d="m298 230 30-17v46l-30 17v-46Z" fill="#e8bb88" />
            <path d="m153 237 67 39v42l-67-40v-41Z" fill="#fff0d9" />
            <path d="m162 254 38 22m-38-12 46 27m-46-16 24 14" stroke="#936344" stroke-width="3" />
            <path
                d="m162 300 3 2m4 2 3 2m4 2 2 2m4 2 3 2m4 2 3 2"
                stroke="#7f4d35"
                stroke-width="2"
            />
            <path
                d="m317 299 17-10m-13 2v17m9-22v17"
                stroke="#ffc08b"
                stroke-width="2"
                stroke-linecap="round"
            />
            <path d="m133 192 112 66 122-68M245 258v121" stroke="#ffdcad" stroke-opacity=".25" />
        </svg>
        <span class="floating-label label-pickup">
            <span aria-hidden="true">●</span>
            Collecte
        </span>
        <span class="floating-label label-destination">
            <span aria-hidden="true">↗</span>
            Destination
        </span>
        <div class="shipment-ticket">
            <div class="ticket-heading">
                <span class="ticket-icon" aria-hidden="true">↗</span>
                <div>
                    <small>TOUT EST DANS LE SUIVI</small>
                    <strong>
                        Votre colis avance.
                        <br />
                        Vous aussi.
                    </strong>
                </div>
                <span class="ticket-arrow" aria-hidden="true">↗</span>
            </div>
            <div class="ticket-route" aria-hidden="true">
                <span class="route-point complete"></span>
                <span class="route-segment complete"></span>
                <span class="route-point complete"></span>
                <span class="route-segment"></span>
                <span class="route-point"></span>
            </div>
            <div class="ticket-labels">
                <span>Collecte</span>
                <span>En route</span>
                <span>Remise</span>
            </div>
        </div>
        <span class="visual-footnote">ILLUSTRATION DU PARCOURS</span>
    </div>
</section>
<div class="service-strip">
    <span>
        <span class="strip-icon" aria-hidden="true">↗</span>
        Un seul espace pour tout suivre
    </span>
    <span>
        <span class="strip-icon" aria-hidden="true">◎</span>
        Chaque étape à votre portée
    </span>
    <span>
        <span class="strip-icon" aria-hidden="true">◇</span>
        Du départ à la remise
    </span>
</div>
<div class="section-heading">
    <div>
        <p class="eyebrow">COMMENT ÇA MARCHE</p>
        <h2>
            La distance change.
            <br />
            La simplicité reste.
        </h2>
    </div>
    <span>Trois espaces. Un parcours fluide.</span>
</div>
<section class="cards three journey-steps">
    <article class="card">
        <div class="step-top">
            <span class="step-number">01 / CLIENT</span>
            <span class="step-symbol" aria-hidden="true">↗</span>
        </div>
        <h3>
            Vous demandez.
            <br />
            On prend le relais.
        </h3>
        <p>
            Une adresse de collecte, une destination, les détails du colis. Votre demande commence
            ici.
        </p>
        <a href="<?= $e($url('/client')) ?>">
            L’espace client
            <span aria-hidden="true">↗</span>
        </a>
    </article>
    <article class="card">
        <div class="step-top">
            <span class="step-number">02 / GESTION</span>
            <span class="step-symbol" aria-hidden="true">⊞</span>
        </div>
        <h3>
            Une organisation
            <br />
            qui fait avancer.
        </h3>
        <p>
            Les demandes sont traitées et les livreurs affectés. Chaque livraison trouve sa
            prochaine étape.
        </p>
        <a href="<?= $e($url('/gestion')) ?>">
            L’espace gestionnaire
            <span aria-hidden="true">↗</span>
        </a>
    </article>
    <article class="card">
        <div class="step-top">
            <span class="step-number">03 / LIVREUR</span>
            <span class="step-symbol" aria-hidden="true">⌁</span>
        </div>
        <h3>
            Sur le terrain.
            <br />
            Toujours dans le suivi.
        </h3>
        <p>
            De la collecte à la remise, le livreur actualise sa mission. Vous retrouvez le fil du
            trajet.
        </p>
        <a href="<?= $e($url('/livreur/missions')) ?>">
            L’espace livreur
            <span aria-hidden="true">↗</span>
        </a>
    </article>
</section>
<section class="closing-banner">
    <div>
        <p class="eyebrow">ON FAIT UN BOUT DE CHEMIN ?</p>
        <h2>
            La prochaine livraison
            <br />
            commence avec vous.
        </h2>
    </div>
    <a class="button" href="<?= $e($url('/inscription')) ?>">
        Créer mon espace
        <span aria-hidden="true">↗</span>
    </a>
</section>
