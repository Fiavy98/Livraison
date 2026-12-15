<?php

namespace app\api\v1;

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
        $this->app->json(array_map([LivraisonPresenterV1::class, 'presenter'], $livraisons));
    }

    public function lire(string $id): void
    {
        $livraison = $this->modele->trouver($this->app->db(), (int) $id, $this->idClient());
        if ($livraison === null) {
            $this->app->notFound();
            return;
        }
        $this->app->json(LivraisonPresenterV1::presenter($livraison));
    }

    private function idClient(): int
    {
        return (int) $_SESSION['utilisateur']['id'];
    }
}
