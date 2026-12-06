<?php
// Données fictives du squelette ; les identifiants ne représentent pas des sessions.
$base = [
    'client_id' => 1,
    'client_name' => 'Aina Rakoto',
    'courier_id' => null,
    'courier_name' => null,
    'pickup_address' => '12, rue des Jasmins, Analakely',
    'recipient_phone' => '034 00 000 00',
    'package_description' => 'Colis fragile — articles de papeterie',
    'weight' => '2,5',
    'created_at' => '06/12/2026 à 08:30',
];
$items = [
    [
        'id' => 1,
        'tracking_code' => 'LIV-2026-001',
        'recipient_name' => 'Miora Rabe',
        'destination_address' => '24, avenue de l’Indépendance, Antanimena',
        'status' => 'EN_ATTENTE',
    ],
    [
        'id' => 2,
        'tracking_code' => 'LIV-2026-002',
        'recipient_name' => 'Hery Andria',
        'destination_address' => '8, route d’Ivandry, Ivandry',
        'status' => 'ACCEPTEE',
    ],
    [
        'id' => 3,
        'tracking_code' => 'LIV-2026-003',
        'recipient_name' => 'Soa Ral',
        'destination_address' => '15, rue du Marché, Ankorondrano',
        'status' => 'EN_TRANSIT',
        'courier_id' => 3,
        'courier_name' => 'Tojo R.',
    ],
    [
        'id' => 4,
        'tracking_code' => 'LIV-2026-004',
        'recipient_name' => 'Fara N.',
        'destination_address' => '3, rue des Écoles, Ambohijatovo',
        'status' => 'AFFECTEE',
        'client_id' => 2,
        'client_name' => 'Noro R.',
        'courier_id' => 3,
        'courier_name' => 'Tojo R.',
    ],
];
$steps = [
    [
        'status' => 'EN_ATTENTE',
        'date' => '06/12/2026 à 08:30',
        'note' => 'Demande créée par le client.',
    ],
    [
        'status' => 'ACCEPTEE',
        'date' => '06/12/2026 à 08:40',
        'note' => 'Demande acceptée par le gestionnaire.',
    ],
    [
        'status' => 'AFFECTEE',
        'date' => '06/12/2026 à 08:50',
        'note' => 'Mission affectée à Tojo R.',
    ],
    [
        'status' => 'RECUPEREE',
        'date' => '06/12/2026 à 09:10',
        'note' => 'Colis récupéré à la collecte.',
    ],
    [
        'status' => 'EN_TRANSIT',
        'date' => '06/12/2026 à 09:20',
        'note' => 'Colis en route vers le destinataire.',
    ],
];
return array_map(static function ($item) use ($base, $steps) {
    $position = array_search($item['status'], array_column($steps, 'status'), true);
    return $item + $base + ['history' => array_slice($steps, 0, $position + 1)];
}, $items);
