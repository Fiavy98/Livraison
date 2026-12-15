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

    public function creer(): void
    {
        $donnees = $this->lireDonnees();
        if ($donnees === null) {
            return;
        }

        $db = $this->app->db();
        $idClient = $this->idClient();
        $db->beginTransaction();
        try {
            $id = $this->modele->creer($db, $idClient, $donnees);
            $livraison = $this->modele->trouver($db, $id, $idClient);
            $db->commit();
        } catch (\Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }

        $base = $this->app->request()->base;
        $this->app->response()->header('Location', rtrim($base, '/') . "/api/v1/livraisons/$id");
        Reponse::ok($this->app, LivraisonPresenterV1::presenter($livraison), 201);
    }

    public function modifier(string $id): void
    {
        $donnees = $this->lireDonnees();
        if ($donnees === null) {
            return;
        }

        $db = $this->app->db();
        $idClient = $this->idClient();
        $db->beginTransaction();
        try {
            if (!$this->modele->modifierCoordonnees($db, (int) $id, $idClient, $donnees)) {
                $livraison = $this->modele->trouver($db, (int) $id, $idClient);
                $db->rollBack();
                if ($livraison === null) {
                    Reponse::erreur($this->app, 'Livraison introuvable', 404);
                    return;
                }
                Reponse::erreur($this->app, 'Seule une livraison en attente peut être modifiée', 409);
                return;
            }
            $livraison = $this->modele->trouver($db, (int) $id, $idClient);
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
        Reponse::ok($this->app, LivraisonPresenterV1::presenter($livraison));
    }

    public function supprimer(string $id): void
    {
        try {
            $this->modele->supprimer($this->app->db(), (int) $id, $_SESSION['utilisateur']);
        } catch (\RuntimeException $exception) {
            if (!in_array($exception->getCode(), [404, 409], true)) {
                throw $exception;
            }
            $code = $exception->getCode();
            if ($code === 409 && $this->modele->trouver($this->app->db(), (int) $id, $this->idClient()) === null) {
                $code = 404;
            }
            Reponse::erreur($this->app, $code === 404 ? 'Livraison introuvable' : $exception->getMessage(), $code);
            return;
        }
        $this->app->response()->status(204);
    }

    private function lireDonnees(): ?array
    {
        $requete = $this->app->request();
        $type = strtolower(trim(explode(';', $requete->type, 2)[0]));
        $objet = $type === 'application/json' ? json_decode($requete->getBody()) : null;
        if (!$objet instanceof \stdClass) {
            Reponse::erreur($this->app, 'Corps JSON invalide', 400);
            return null;
        }

        $donnees = (array) $objet;
        $erreurs = $this->modele->valider($donnees);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($this->app, "$champ : $erreurs[$champ]", 400);
            return null;
        }
        return $this->modele->normaliserDonnees($donnees);
    }

    private function idClient(): int
    {
        return (int) $_SESSION['utilisateur']['id'];
    }
}
