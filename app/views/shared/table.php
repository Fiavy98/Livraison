<?php $detailBase = [
    'client' => '/client/livraisons/',
    'management' => '/gestion/demandes/',
    'courier' => '/livreur/missions/',
][$role]; ?>
<?php if (!$rows): ?>
    <?php require __DIR__ . '/empty.php'; ?>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <caption class="sr-only"><?= $e($title) ?> — livraisons d’exemple</caption>
            <thead>
                <tr>
                    <th scope="col">N° de suivi</th>
                    <th scope="col">Destinataire / destination</th>
                    <th scope="col">État</th>
                    <th scope="col">Livreur</th>
                    <th scope="col">Détail</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $item): ?>
                    <tr>
                        <td>
                            <strong><?= $e($item['tracking_code']) ?></strong>
                            <small><?= $e($item['created_at']) ?></small>
                        </td>
                        <td>
                            <?= $e($item['recipient_name']) ?>
                            <small><?= $e($item['destination_address']) ?></small>
                        </td>
                        <td><span class="badge status-<?= $e($item['status']) ?>"><?= $e($statuses[$item['status']]) ?></span></td>
                        <td><?= $e($item['courier_name'] ?? 'Non affecté') ?></td>
                        <td>
                            <a
                                class="table-link"
                                href="<?= $e($url($detailBase . $item['id'])) ?>"
                                aria-label="Voir <?= $e($item['tracking_code']) ?>"
                            >
                                Voir →
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
