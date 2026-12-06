<?php
// Membre 2 : gestion opérationnelle et missions.
$router->get('/gestion', function () use ($screens) {
    $screens->dashboard('management');
});
$router->get('/gestion/demandes', function () use ($screens) {
    $screens->deliveries('management');
});
$router->get('/gestion/demandes/@id:[0-9]+/affecter', [$screens, 'assignment']);
$router->get('/gestion/demandes/@id:[0-9]+', function ($id) use ($screens) {
    $screens->detail('management', $id);
});
$router->get('/gestion/livraisons', function () use ($screens) {
    $screens->deliveries('management', true);
});
$router->get('/gestion/livreurs', [$screens, 'couriers']);
$router->get('/livreur/missions', function () use ($screens) {
    $screens->deliveries('courier');
});
$router->get('/livreur/missions/@id:[0-9]+/maj', [$screens, 'updateMission']);
$router->get('/livreur/missions/@id:[0-9]+', function ($id) use ($screens) {
    $screens->detail('courier', $id);
});
