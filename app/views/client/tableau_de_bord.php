<p class="intro">Bonjour <?= $e($_SESSION['utilisateur']['nom'] ?? '') ?>. Retrouvez vos demandes et leur avancement.</p>
<?php require __DIR__ . '/../shared/dashboard.php'; ?>
