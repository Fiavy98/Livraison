<?php
// Membre 1 : espace client et demandes.
$router->get('/client', function () use ($screens) {
    $screens->dashboard('client');
});
$router->get('/client/profil', [$screens, 'profile']);
$router->get('/client/livraisons/nouvelle', [$screens, 'newDelivery']);
$router->get('/client/livraisons', function () use ($screens) {
    $screens->deliveries('client');
});
$router->get('/client/livraisons/@id:[0-9]+', function ($id) use ($screens) {
    $screens->detail('client', $id);
});
