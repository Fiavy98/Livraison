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
    <div class="actions">
        <?php if ( $role === 'client' && $row['status'] === 'EN_ATTENTE' ): ?>
            <button disabled type="button" class="danger">Annuler la demande</button>
        <?php elseif ( $role === 'management' && $row['status'] === 'EN_ATTENTE' ): ?>
            <button disabled type="button">Accepter</button>
            <button disabled type="button" class="danger">Refuser</button>
        <?php elseif ( $role === 'management' && $row['status'] === 'ACCEPTEE' ): ?>
            <a class="button" href="<?= $e($url('/gestion/demandes/' . $row['id'] . '/affecter')) ?>">Affecter un livreur</a>
        <?php elseif ( $role === 'courier' && in_array($row['status'], ['AFFECTEE', 'RECUPEREE', 'EN_TRANSIT'], true) ): ?>
            <a class="button" href="<?= $e($url('/livreur/missions/' . $row['id'] . '/maj')) ?>">Mettre à jour la mission</a>
        <?php else: ?>
            <p class="muted">Aucune action à effectuer à cette étape.</p>
        <?php endif; ?>
    </div>
    <p class="muted">Les actions d’écriture seront disponibles lors du développement métier.</p>
</section>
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
