<div class="section-heading">
    <p>Créée le <?= $e($row['created_at']) ?></p>
    <span class="badge status-<?= $e($row['status']) ?>"><?= $e($statuses[$row['status']]) ?></span>
</div>
<section class="cards two">
    <article class="card">
        <h2>Le trajet</h2>
        <dl>
            <dt>Collecte</dt>
            <dd><?= $e($row['pickup_address']) ?></dd>
            <dt>Destination</dt>
            <dd><?= $e($row['destination_address']) ?></dd>
            <dt>Destinataire</dt>
            <dd><?= $e($row['recipient_name']) ?> · <?= $e($row['recipient_phone']) ?></dd>
        </dl>
    </article>
    <article class="card">
        <h2>Le colis</h2>
        <dl>
            <dt>Description</dt>
            <dd><?= $e($row['package_description']) ?></dd>
            <dt>Poids</dt>
            <dd><?= $e($row['weight']) ?> kg</dd>
            <dt>Client</dt>
            <dd><?= $e($row['client_name']) ?></dd>
            <dt>Livreur</dt>
            <dd><?= $e($row['courier_name'] ?? 'En attente d’affectation') ?></dd>
        </dl>
    </article>
</section>
<section class="card">
    <h2>Actions</h2>
    <?php if (in_array($role, ['management', 'courier'], true) && ($_GET['succes'] ?? '') === 'etat'): ?>
        <p class="notice success" role="status">L’état de la demande a été mis à jour.</p>
    <?php elseif ($role === 'management' && ($_GET['erreur'] ?? '') === 'etat'): ?>
        <p class="notice failure" role="alert">La demande n’a pas pu être modifiée. Vérifiez son état et réessayez.</p>
    <?php endif; ?>
    <div class="actions">
        <?php if ($role === 'client' && ($_GET['erreur'] ?? '') === 'suppression'): ?>
            <p class="notice failure" role="alert">La demande n’a pas pu être supprimée. Seule une demande en attente peut être supprimée.</p>
        <?php endif; ?>
        <?php if (isset($_GET['annulation']) && $_GET['annulation'] === 'succes'): ?>
            <p class="notice success" role="status">La demande a été annulée.</p>
        <?php elseif ( $role === 'client' && $row['status'] === 'EN_ATTENTE' ): ?>
            <?php if (isset($_GET['annulation']) && $_GET['annulation'] === 'succes'): ?>
                <p class="notice success" role="status">La demande a été annulée.</p>
            <?php elseif (isset($_GET['erreur'])): ?>
                <p class="notice failure" role="alert">La demande ne peut pas être annulée.</p>
            <?php else: ?>
                <form method="post" action="<?= $e($url('/client/livraisons/' . $row['id'] . '/annuler')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
                    <button type="submit" class="danger">Annuler la demande</button>
                </form>
                <form method="post" action="<?= $e($url('/client/livraisons/' . $row['id'] . '/supprimer')) ?>" onsubmit="return confirm('Supprimer définitivement cette demande de livraison ? Cette action est irréversible.');">
                    <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
                    <button type="submit" class="danger">Supprimer la demande</button>
                </form>
            <?php endif; ?>
        <?php elseif ( $role === 'management' && $row['status'] === 'EN_ATTENTE' ): ?>
            <?php
            if (empty($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
            ?>
            <form method="post" action="<?= $e($url('/gestion/demandes/' . $row['id'] . '/accepter')) ?>">
                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
                <button type="submit">Accepter</button>
            </form>
            <form method="post" action="<?= $e($url('/gestion/demandes/' . $row['id'] . '/refuser')) ?>">
                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
                <button type="submit" class="danger">Refuser</button>
            </form>
        <?php elseif ( $role === 'management' && $row['status'] === 'ACCEPTEE' ): ?>
            <a class="button" href="<?= $e($url('/gestion/demandes/' . $row['id'] . '/affecter')) ?>">Affecter un livreur</a>
        <?php elseif ( $role === 'courier' && in_array($row['status'], ['AFFECTEE', 'RECUPEREE', 'EN_TRANSIT'], true) ): ?>
            <a class="button" href="<?= $e($url('/livreur/missions/' . $row['id'] . '/maj')) ?>">Mettre à jour la mission</a>
        <?php else: ?>
            <p class="muted">Aucune action à effectuer à cette étape.</p>
        <?php endif; ?>
    </div>
</section>
<?php if (!empty($preuve)): ?>
    <section class="card">
        <h2>Résultat de la livraison</h2>
        <dl>
            <?php if ($row['status'] === 'LIVREE'): ?>
                <dt>Reçu par</dt><dd><?= $e($preuve['nom_personne_reception']) ?></dd>
                <dt>Date de remise</dt><dd><?= $e($preuve['date_livraison']) ?></dd>
            <?php elseif ($row['status'] === 'ECHEC'): ?>
                <dt>Motif de l’échec</dt><dd><?= $e($preuve['motif_echec']) ?></dd>
            <?php endif; ?>
        </dl>
    </section>
<?php endif; ?>
<section class="card">
    <h2>Historique de la livraison</h2>
    <ol class="timeline">
        <?php foreach ( $row['history'] as $event ): ?>
            <li>
                <strong><?= $e($statuses[$event['status']]) ?></strong>
                <small><?= $e($event['date']) ?></small>
                <p><?= $e($event['note']) ?></p>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<a href="<?= $e(
    $url(
        [
            'client' => '/client/livraisons',
            'management' => '/gestion/demandes',
            'courier' => '/livreur/missions'
        ][$role]
    )
) ?>">← Retour à la liste</a>
