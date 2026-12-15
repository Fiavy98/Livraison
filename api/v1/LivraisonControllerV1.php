<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\DemandeLivraison;
use flight\Engine;

class LivraisonControllerV1
{
    private Engine $app;
    private DemandeLivraison $modele;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->modele = new DemandeLivraison();
    }

    public function lister(): void
    {
        $livraisons = $this->modele->listerPourClient($this->app->db(), $this->idClient());
        Reponse::ok($this->app, array_map([LivraisonPresenterV1::class, 'presenter'], $livraisons));
    }

    public function lire(string $id): void
    {
        $livraison = $this->modele->trouver($this->app->db(), (int) $id, $this->idClient());
        if ($livraison === null) {
            Reponse::erreur($this->app, 'Livraison introuvable', 404);
            return;
        }
        Reponse::ok($this->app, LivraisonPresenterV1::presenter($livraison));
    }

    private function idClient(): int
    {
        return (int) $_SESSION['utilisateur']['id'];
    }
}
