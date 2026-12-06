<?php
$menus = [
    'public' => ['/' => 'Accueil', '/connexion' => 'Connexion', '/inscription' => 'Inscription'],
    'client' => [
        '/client' => 'Vue d’ensemble',
        '/client/livraisons' => 'Mes livraisons',
        '/client/livraisons/nouvelle' => 'Nouvelle demande',
        '/client/profil' => 'Mon profil',
    ],
    'management' => [
        '/gestion' => 'Vue d’ensemble',
        '/gestion/demandes' => 'Demandes à traiter',
        '/gestion/livraisons' => 'Livraisons',
        '/gestion/livreurs' => 'Livreurs',
    ],
    'courier' => ['/livreur/missions' => 'Mes missions'],
];
$roleNames = [
    'public' => 'Bienvenue',
    'client' => 'Espace client',
    'management' => 'Espace gestionnaire',
    'courier' => 'Espace livreur',
];
$icons = [
    '/' => 'M3 10 12 3l9 7v10H3Z M9 20v-7h6v7',
    '/connexion' => 'M14 4h6v16h-6 M3 12h12 M10 7l5 5-5 5',
    '/inscription' =>
        'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z M4 21v-2a6 6 0 0 1 6-6h4 M19 14v8 M15 18h8',
    '/client' => 'M3 3h7v7H3Z M14 3h7v7h-7Z M3 14h7v7H3Z M14 14h7v7h-7Z',
    '/client/livraisons' => 'm3 7 9-4 9 4v10l-9 4-9-4Z M3 7l9 4 9-4 M12 11v10 M7 5l10 4',
    '/client/livraisons/nouvelle' => 'M12 5v14 M5 12h14',
    '/client/profil' =>
        'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2',
    '/gestion' => 'M3 3h7v7H3Z M14 3h7v7h-7Z M3 14h7v7H3Z M14 14h7v7h-7Z',
    '/gestion/demandes' => 'M5 4h14v17H5Z M9 2h6v4H9Z M8 10h8 M8 14h8 M8 18h5',
    '/gestion/livraisons' =>
        'M3 6h11v12H3Z M14 10h4l3 4v4h-7 M5 18a2 2 0 1 0 4 0 M15 18a2 2 0 1 0 4 0',
    '/gestion/livreurs' =>
        'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z M2 21v-3a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v3 M17 4a4 4 0 0 1 0 7 M19 14a5 5 0 0 1 3 4v3',
    '/livreur/missions' =>
        'M4 4h6v6H4Z M14 14h6v6h-6Z M17 4h3v6h-3 M4 14v6h6 M10 7h4 M7 10v4 M14 17h-4',
];
?>
<!doctype html>
<html lang="fr">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?= $e($title) ?> · Livraison</title>
        <link rel="stylesheet" href="<?= $e($url('/assets/css/app.css')) ?>" />
    </head>
    <body class="space-<?= $e($role . ($currentPath === $url('/') ? ' home-page' : '')) ?>">
        <a class="skip-link" href="#contenu">Aller au contenu</a>
        <header class="topbar">
            <a class="brand" href="<?= $e($url('/')) ?>">
                <span class="brand-mark" aria-hidden="true">↗</span>
                livraison
                <span class="brand-dot">.</span>
            </a>
            <div class="topbar-right">
                <span class="topbar-caption">Votre prochain départ commence ici.</span>
                <span class="preview-label">
                    <span class="live-dot" aria-hidden="true"></span>
                    Mode aperçu
                </span>
            </div>
        </header>
        <div class="shell">
            <aside class="sidebar" aria-label="Navigation principale">
                <p class="eyebrow"><?= $e($roleNames[$role]) ?></p>
                <nav>
                    <?php foreach ($menus[$role] as $path => $label): ?>
                        <a href="<?= $e($url($path)) ?>" <?= $currentPath === $url($path) ? 'aria-current="page"' : '' ?>>
                            <svg
                                class="nav-icon"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="<?= $e($icons[$path]) ?>" />
                            </svg>
                            <?= $e($label) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <div class="preview-nav">
                    <p class="eyebrow">Explorer les espaces</p>
                    <a href="<?= $e($url('/client')) ?>">
                        Client
                        <span aria-hidden="true">↗</span>
                    </a>
                    <a href="<?= $e($url('/gestion')) ?>">
                        Gestionnaire
                        <span aria-hidden="true">↗</span>
                    </a>
                    <a href="<?= $e($url('/livreur/missions')) ?>">
                        Livreur
                        <span aria-hidden="true">↗</span>
                    </a>
                    <a href="<?= $e($url('/apercu/composants')) ?>">États et messages</a>
                </div>
                <div class="sidebar-note">
                    <span class="note-icon" aria-hidden="true">↗</span>
                    <strong>
                        Le dernier kilomètre.
                        <br />
                        La même attention.
                    </strong>
                    <p>Du premier départ à la dernière remise.</p>
                    <span class="note-line" aria-hidden="true"></span>
                </div>
            </aside>
            <main id="contenu" tabindex="-1">
                <details class="notice">
                    <summary>
                        <strong>Mode maquette.</strong>
                        Découvrez les écrans du service.
                    </summary>
                    <p>
                        Données fictives, accès libres et actions désactivées. Aucun compte ni
                        aucune livraison ne sont enregistrés.
                    </p>
                </details>
                <nav class="breadcrumb" aria-label="Fil d’Ariane">
                    <a href="<?= $e($url('/')) ?>">Accueil</a>
                    <span aria-hidden="true">/</span>
                    <span><?= $e($title) ?></span>
                </nav>
                <div class="page-heading">
                    <p class="eyebrow"><?= $e($roleNames[$role]) ?></p>
                    <h1><?= $e($title) ?></h1>
                </div>
                <?= $pageContent ?>
                <footer>
                    <strong>Livraison.</strong>
                    <span>De la collecte au dernier kilomètre.</span>
                </footer>
            </main>
        </div>
    </body>
</html>
