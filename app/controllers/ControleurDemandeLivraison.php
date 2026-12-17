<?php

namespace app\controllers;
use app\models\DemandeLivraison;
use app\services\OptionsListe;

class ControleurDemandeLivraison extends ControleurBase
{
    public function nouvelleDemande(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $this->render('client/nouvelle_livraison', 'Nouvelle demande de livraison', 'client');
    }

    public function creerDemande(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;
        if ($userId <= 0) {
            $this->app->redirect('/erreurs/403', 403);
            return;
        }

        $cleEnvoi = $this->app->request()->data->cle_envoi;
        if (!is_string($cleEnvoi) || !preg_match('/^[a-f0-9]{64}$/D', $cleEnvoi)) {
            $this->app->response()->status(422);
            $this->render('client/nouvelle_livraison', 'Nouvelle demande de livraison', 'client', [
                'erreurEnvoi' => 'Le formulaire a expiré. Rechargez cette page avant de réessayer.',
            ]);
            return;
        }

        $formulaire = $this->app->request()->data;
        $donnees = [
            'adresse_collecte' => $formulaire->pickup_address,
            'adresse_destination' => $formulaire->destination_address,
            'nom_destinataire' => $formulaire->recipient_name,
            'telephone_destinataire' => $formulaire->recipient_phone,
            'description_colis' => $formulaire->package_description,
            'poids' => $formulaire->weight,
            'date_souhaitee' => $formulaire->desired_date,
            'commentaire' => $formulaire->comment,
        ];
        $modele = new DemandeLivraison();
        $erreurs = $modele->valider($donnees);
        if ($erreurs !== []) {
            $codes = ['poids' => 'poids', 'date_souhaitee' => 'date'];
            $code = $codes[array_key_first($erreurs)] ?? 'champs';
            $this->app->redirect('/client/livraisons/nouvelle?erreur=' . $code);
            return;
        }
        $donnees = $modele->normaliserDonnees($donnees);

        $db = $this->app->db();
        try {
            $db->beginTransaction();
            $nouvelEnvoi = \app\services\EnvoiFormulaire::reserver($db, $userId, $cleEnvoi, [
                $donnees['adresse_collecte'],
                $donnees['adresse_destination'],
                $donnees['nom_destinataire'],
                $donnees['telephone_destinataire'],
                $donnees['description_colis'],
                $donnees['poids'],
                $donnees['date_souhaitee'] ?? '',
                $donnees['commentaire'] ?? '',
            ]);
            if (!$nouvelEnvoi) {
                $db->commit();
                $this->app->redirect('/client/livraisons?succes=creee');
                return;
            }
            $modele->creer($db, $userId, $donnees);
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($exception instanceof \DomainException && $exception->getCode() === 409) {
                $this->app->response()->status(409);
                $this->render('client/nouvelle_livraison', 'Nouvelle demande de livraison', 'client', [
                    'erreurEnvoi' => $exception->getMessage(),
                ]);
                return;
            }
            $this->app->redirect('/client/livraisons/nouvelle?erreur=serveur');
            return;
        }

        $this->app->redirect('/client/livraisons?succes=creee');
    }

    public function listeDemandesClient(): void
    {
        $options = new OptionsListe($this->app->request()->query, OptionsListe::LIVRAISONS);
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;

        $query = $this->app->request()->query;
        $search = is_string($query->q) ? trim($query->q) : '';
        $status = is_string($query->statut) ? strtoupper(trim($query->statut)) : '';

        $page = max(1, is_scalar($query->page) ? (int) $query->page : 1);
        $resultat = (new DemandeLivraison())->lister($this->app->db(), $userId, $search, $status, $options, $page);
        ['page' => $page, 'totalPages' => $totalPages, 'totalRows' => $totalRows, 'perPage' => $perPage] = $resultat;

        $rows = [];
        foreach ($resultat['livraisons'] as $row) {
            $rows[] = $this->normaliserDemande($row);
        }

        $this->render(
            'client/liste_livraisons',
            'Mes livraisons',
            'client',
            compact('rows', 'search', 'status', 'page', 'totalPages', 'totalRows', 'perPage') +
            $options->vue($search, $status),
        );
    }

    public function detailDemandeClient($id): void
    {
        $row = $this->trouverDemandeClient((int) $id);
        if ($row === null) {
            return;
        }
        $this->render(
            'client/detail_livraison',
            'Détail de la livraison',
            'client',
            compact('row'),
        );
    }

    public function annulerDemande($id): void
    {
        $row = $this->trouverDemandeClient((int) $id);
        if ($row === null) {
            return;
        }
        if (($row['status'] ?? '') !== 'EN_ATTENTE') {
            $this->app->redirect('/client/livraisons/' . (int) $id . '?erreur=annulation');
            return;
        }

        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;
        try {
            $this->app->db()->beginTransaction();
            if ((new DemandeLivraison())->modifier($this->app->db(), (int) $id, $userId)) {
                \app\services\JournalAudit::enregistrer($this->app, 'demande_annulee', 'demande_livraison', (int) $id);
            }
            $this->app->db()->commit();
        } catch (\Throwable $exception) {
            if ($this->app->db()->inTransaction()) {
                $this->app->db()->rollBack();
            }
            $this->app->redirect('/client/livraisons/' . (int) $id . '?erreur=serveur');
            return;
        }

        $this->app->redirect('/client/livraisons/' . (int) $id . '?annulation=succes');
    }

    public function supprimerDemande($id): void
    {
        try {
            (new DemandeLivraison())->supprimer(
                $this->app->db(),
                (int) $id,
                $_SESSION['utilisateur'],
            );
        } catch (\Throwable $exception) {
            if ($exception->getCode() === 404) {
                $this->error(404);
                return;
            }
            $this->app->redirect('/client/livraisons/' . (int) $id . '?erreur=suppression');
            return;
        }
        $this->app->redirect('/client/livraisons?succes=supprimee');
    }

    private function trouverDemandeClient(int $id): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $sessionUser = $_SESSION['utilisateur'] ?? null;
        $userId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;

        $row = (new DemandeLivraison())->trouver($this->app->db(), $id, $userId);
        if ($row === null) {
            $this->error(404);
            return null;
        }

        return $this->normaliserDemande($row);
    }

    private function normaliserDemande(array $row): array
    {
        $db = $this->app->db();
        $modele = new DemandeLivraison();
        $id = (int) $row['id'];
        $livreur = $modele->trouverLivreurActif($db, $id);

        $history = [];
        foreach ($modele->listerHistorique($db, $id) as $event) {
            $history[] = [
                'status' => $event['nouvel_etat'],
                'date' => $event['date_changement'],
                'note' => $event['commentaire'] ?? '',
            ];
        }

        return [
            'id' => (int) $row['id'],
            'tracking_code' => $row['code_suivi'],
            'client_id' => (int) $row['id_client'],
            'client_name' => $row['client_name'],
            'pickup_address' => $row['adresse_collecte'],
            'destination_address' => $row['adresse_destination'],
            'recipient_name' => $row['nom_destinataire'],
            'recipient_phone' => $row['telephone_destinataire'],
            'package_description' => $row['description_colis'],
            'weight' => $row['poids'] !== null ? (float) $row['poids'] : '—',
            'status' => $row['etat'],
            'courier_name' => $livreur['nom'] ?? null,
            'created_at' => $row['date_creation'],
            'history' => $history,
        ];
    }
}
