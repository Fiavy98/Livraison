<?php
/** Démarrer composer start, puis php tests/smoke.php [http://localhost:8000]. */
$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$count = 0;
function check(bool $condition, string $message): void
{
    global $count;
    if (!$condition) {
        fwrite(STDERR, "ÉCHEC : $message\n");
        exit(1);
    }
    $count++;
}
function request(string $path, int $expected = 200, string $method = 'GET'): string
{
    global $base;
    $context = stream_context_create([
        'http' => ['method' => $method, 'ignore_errors' => true, 'timeout' => 10],
    ]);
    $body = file_get_contents($base . $path, false, $context);
    check($body !== false, "$method $path accessible");
    check(
        strpos($http_response_header[0], " $expected ") !== false,
        "$method $path : code $expected",
    );
    if ($expected === 405) {
        return $body;
    }
    check(strpos($body, '<html lang="fr">') !== false, "$path : document français");
    check(strpos($body, 'Mode maquette.') !== false, "$path : mode maquette explicite");
    check(
        !preg_match('/(?:Warning|Fatal error|Deprecated|Notice):/', $body),
        "$path : aucune erreur PHP",
    );
    return $body;
}
$paths = [
    '/',
    '/inscription',
    '/connexion',
    '/client',
    '/client/profil',
    '/client/livraisons/nouvelle',
    '/client/livraisons',
    '/client/livraisons/1',
    '/client/livraisons/3',
    '/gestion',
    '/gestion/demandes',
    '/gestion/demandes/1',
    '/gestion/demandes/2',
    '/gestion/demandes/2/affecter',
    '/gestion/livraisons',
    '/gestion/livreurs',
    '/livreur/missions',
    '/livreur/missions/3',
    '/livreur/missions/4',
    '/livreur/missions/3/maj',
    '/livreur/missions/4/maj',
    '/apercu/composants',
];
$links = [];
foreach ($paths as $path) {
    $body = request($path);
    preg_match_all('/href="([^"#]+)"/', $body, $matches);
    foreach ($matches[1] as $link) {
        $links[html_entity_decode($link, ENT_QUOTES, 'UTF-8')] = true;
    }
}
foreach ([403, 404, 500] as $code) {
    request('/erreurs/' . $code, $code);
}
foreach (
    [
        '/inconnue',
        '/client/livraisons/999',
        '/client/livraisons/4',
        '/livreur/missions/1',
        '/gestion/demandes/999',
        '/client/livraisons/abc',
    ]
    as $path
) {
    request($path, 404);
}
$body = request('/client/livraisons?statut=EN_ATTENTE');
check(
    strpos($body, 'LIV-2026-001') !== false && strpos($body, 'LIV-2026-003') === false,
    'Filtre par état',
);
$body = request('/gestion/demandes?q=Hery');
check(
    strpos($body, 'LIV-2026-002') !== false && strpos($body, 'LIV-2026-001') === false,
    'Recherche destinataire',
);
$body = request('/client/livraisons?q=introuvable');
check(strpos($body, 'Aucune livraison à afficher') !== false, 'État liste vide');
$body = request('/client/livraisons?q=%3Cscript%3Ealert(1)%3C%2Fscript%3E');
check(
    strpos($body, '<script>alert(1)</script>') === false &&
        strpos($body, '&lt;script&gt;') !== false,
    'Recherche échappée',
);
request('/client/livraisons?q[]=x&statut[]=x');
foreach (
    [
        '/inscription',
        '/connexion',
        '/client/profil',
        '/client/livraisons/nouvelle',
        '/gestion/demandes/2/affecter',
        '/livreur/missions/3/maj',
    ]
    as $path
) {
    check(
        strpos(request($path), '<fieldset disabled>') !== false,
        "$path : formulaire de maquette désactivé",
    );
    request($path, 405, 'POST');
}
check(
    strpos(request('/gestion/demandes/1/affecter'), 'Seule une demande acceptée') !== false,
    'Affectation réservée à une demande acceptée',
);
$body = request('/livreur/missions/4/maj');
check(
    strpos($body, 'value="RECUPEREE"') !== false && strpos($body, 'value="LIVREE"') === false,
    'Aperçu des transitions de mission',
);
foreach (array_keys($links) as $link) {
    if (strpos($link, '/assets/') === 0) {
        check(file_get_contents($base . $link) !== false, 'Feuille de style accessible');
    } elseif (strpos($link, '/erreurs/') !== 0) {
        request($link);
    }
}
echo "$count vérifications réussies.\n";
