<?php
if (isset($_GET['succes']) && $_GET['succes'] === 'creee'):
?>
    <p class="notice success" role="status">Votre demande de livraison a été créée.</p>
<?php endif; ?>
<?php require __DIR__ . '/../shared/list.php'; ?>
