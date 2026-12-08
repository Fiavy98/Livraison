<p class="intro">Bonjour <?= $e($_SESSION['utilisateur']['nom'] ?? '') ?>. Retrouvez le suivi de vos missions.</p>
<?php require __DIR__ . '/../shared/dashboard.php'; ?>
