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
            <caption class="sr-only"><?= $e($title) ?> — livraisons</caption>
            <thead>
                <tr>
                    <?php
                    $colonnesTri = [
                        'suivi' => 'N° de suivi', 'destinataire' => 'Destinataire',
                        'destination' => 'Destination', 'etat' => 'État',
                        'livreur' => 'Livreur', 'date' => 'Création',
                    ];
                    require __DIR__ . '/entetes_tri.php';
                    ?>
                    <th scope="col"><?= $e($t('Détail')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $item): ?>
                    <tr>
                        <td>
                            <strong><?= $e($item['tracking_code']) ?></strong>
                        </td>
                        <td>
                            <?= $e($item['recipient_name']) ?>
                        </td>
                        <td><?= $e($item['destination_address']) ?></td>
                        <td><span class="badge status-<?= $e($item['status']) ?>"><?= $e($statuses[$item['status']]) ?></span></td>
                        <td><?= $e($item['courier_name'] ?? 'Non affecté') ?></td>
                        <td><?= $e($item['created_at']) ?></td>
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
