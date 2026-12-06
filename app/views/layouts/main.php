<?php
$menus = [
    'public' => ['/' => 'Accueil', '/connexion' => 'Connexion', '/inscription' => 'Inscription'],
    'client' => ['/client' => 'Vue d’ensemble', '/client/livraisons' => 'Mes livraisons', '/client/livraisons/nouvelle' => 'Nouvelle demande', '/client/profil' => 'Mon profil'],
    'management' => ['/gestion' => 'Vue d’ensemble', '/gestion/demandes' => 'Demandes à traiter', '/gestion/livraisons' => 'Livraisons', '/gestion/livreurs' => 'Livreurs'],
    'courier' => ['/livreur/missions' => 'Mes missions'],
];
$roleNames = ['public' => 'Bienvenue', 'client' => 'Espace client', 'management' => 'Espace gestionnaire', 'courier' => 'Espace livreur'];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?> · Livraison</title>
    <link rel="stylesheet" href="<?= $e($url('/assets/css/app.css')) ?>">
</head>
<body>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="topbar">
    <a class="brand" href="<?= $e($url('/')) ?>"><span class="brand-mark" aria-hidden="true">L.</span> Livraison<span class="brand-dot">●</span></a>
    <span class="preview-label">Aperçu du squelette</span>
</header>
<div class="shell">
    <aside class="sidebar" aria-label="Navigation principale">
        <p class="eyebrow"><?= $e($roleNames[$role]) ?></p>
        <nav>
        <?php foreach ($menus[$role] as $path => $label): ?>
            <a href="<?= $e($url($path)) ?>" <?= $currentPath === $url($path) ? 'aria-current="page"' : '' ?>><?= $e($label) ?></a>
        <?php endforeach; ?>
        </nav>
        <div class="preview-nav">
            <p class="eyebrow">Explorer les espaces</p>
            <a href="<?= $e($url('/client')) ?>">Client <span aria-hidden="true">↗</span></a>
            <a href="<?= $e($url('/gestion')) ?>">Gestionnaire <span aria-hidden="true">↗</span></a>
            <a href="<?= $e($url('/livreur/missions')) ?>">Livreur <span aria-hidden="true">↗</span></a>
            <a href="<?= $e($url('/apercu/composants')) ?>">États et messages</a>
        </div>
        <div class="sidebar-note">Un colis.<br>Un trajet.<br>Une livraison suivie.</div>
    </aside>
    <main id="contenu" tabindex="-1">
        <div class="notice" role="note"><strong>Mode maquette.</strong> Données fictives, accès libres et actions désactivées. Aucun compte ni aucune livraison ne sont enregistrés.</div>
        <nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="<?= $e($url('/')) ?>">Accueil</a><span aria-hidden="true">/</span><span><?= $e($title) ?></span></nav>
        <div class="page-heading"><p class="eyebrow"><?= $e($roleNames[$role]) ?></p><h1><?= $e($title) ?></h1></div>
        <?= $pageContent ?>
        <footer>Livraison · Squelette des écrans <span>PHP / FlightPHP</span></footer>
    </main>
</div>
</body>
</html>
