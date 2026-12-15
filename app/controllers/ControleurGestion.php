<?php

namespace app\controllers;

use app\models\DemandeLivraison;
use app\services\OptionsListe;

class ControleurGestion extends ControleurBase
{
    public function tableauDeBord(): void
    {
        $this->afficherTableauDeBord('management');
    }

    public function listeDemandes(): void
    {
        $this->afficherListe('toutes');
    }

    public function demandesEnAttente(): void
    {
        $this->afficherListe('attente');
    }

    private function afficherListe(string $type): void
    {
        $query = $this->app->request()->query;
        $options = new OptionsListe($query, OptionsListe::LIVRAISONS);
        $search = is_string($query->q) ? trim($query->q) : '';
        $status = is_string($query->statut) ? trim($query->statut) : '';
        $etats = [
            'EN_ATTENTE',
            'ACCEPTEE',
            'REFUSEE',
            'ANNULEE',
            'AFFECTEE',
            'RECUPEREE',
            'EN_TRANSIT',
            'LIVREE',
            'ECHEC',
        ];
        if (!in_array($status, $etats, true)) {
            $status = '';
        }

        $pageParam = $query->page;
        $page = is_scalar($pageParam) ? (int) $pageParam : 1;
        $resultat = (new DemandeLivraison())->listerPourGestion($this->app->db(), $type, $search, $status, $options, $page);
        ['rows' => $rows, 'page' => $page, 'perPage' => $perPage, 'totalRows' => $totalRows, 'totalPages' => $totalPages] = $resultat;
        $titres = [
            'toutes' => 'Demandes à traiter',
            'attente' => 'Demandes en attente',
            'en_cours' => 'Livraisons opérationnelles',
            'historique' => 'Livraisons terminées',
        ];
        $this->render(
            'gestion/liste_demandes',
            $titres[$type],
            'management',
            compact('rows', 'search', 'status', 'page', 'totalPages', 'totalRows', 'perPage') +
                $options->vue($search, $status),
        );
    }
    public function detailDemande($id): void
    {
        $modele = new DemandeLivraison();
        $row = $modele->trouverPourGestion($this->app->db(), (int) $id);

        if ($row === null) {
            $this->error(404);
            return;
        }

        $row['history'] = $modele->listerHistorique($this->app->db(), (int) $id);
        $row['history'] = array_map(static function (array $event): array {
            return ['status' => $event['nouvel_etat'], 'date' => $event['date_changement'], 'note' => $event['commentaire']];
        }, $row['history']);

        $this->render('gestion/detail_demande', 'Détail ' . $row['tracking_code'], 'management', [
            'row' => $row,
        ]);
    }
    public function accepterDemande($id): void
    {
        $this->changerEtatDemande((int) $id, 'ACCEPTEE');
    }

    public function refuserDemande($id): void
    {
        $this->changerEtatDemande((int) $id, 'REFUSEE');
    }

    private function changerEtatDemande(int $id, string $nouvelEtat): void
    {
        $jeton = $this->app->request()->data->csrf_token;

        if (
            !is_string($jeton) ||
            !isset($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $jeton)
        ) {
            $this->error(403);
            return;
        }

        $utilisateur = $_SESSION['utilisateur'] ?? null;
        $idUtilisateur = is_array($utilisateur) ? (int) ($utilisateur['id'] ?? 0) : 0;

        if ($idUtilisateur <= 0) {
            $this->error(403);
            return;
        }

        try {
            $service = new \app\services\ServiceChangementEtatLivraison();

            $service->changer($this->app->db(), $id, $nouvelEtat, $idUtilisateur);

            $this->app->redirect('/gestion/demandes/' . $id . '?succes=etat');
        } catch (\Throwable $exception) {
            $this->app->redirect('/gestion/demandes/' . $id . '?erreur=etat');
        }
    }
    public function listeLivreurs(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $statement = $this->app->db()->query(
            "SELECT u.id, u.nom, u.courriel, u.telephone, u.est_actif,
				(SELECT COUNT(*) FROM affectations_livraison a
				 JOIN demandes_livraison d ON d.id = a.id_demande_livraison
				 WHERE a.id_livreur = u.id AND a.est_active = 1
				 AND d.etat IN ('AFFECTEE', 'RECUPEREE', 'EN_TRANSIT')) AS missions_en_cours
			 FROM utilisateurs u WHERE u.role = 'LIVREUR'
			 ORDER BY u.nom ASC, u.id ASC",
        );
        $livreurs = $statement->fetchAll(\PDO::FETCH_ASSOC);
        $this->render(
            'gestion/liste_livreurs',
            'Équipe de livreurs',
            'management',
            compact('livreurs'),
        );
    }

    public function modifierEtatLivreur($id): void
    {
        $data = $this->app->request()->data;
        $jeton = $data->csrf_token;
        if (
            !is_string($jeton) ||
            !isset($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $jeton)
        ) {
            $this->error(403);
            return;
        }
        $etat = $data->est_actif;
        if (!is_string($etat) || !in_array($etat, ['0', '1'], true)) {
            $this->app->redirect('/gestion/livreurs?erreur=etat');
            return;
        }

        // L'interdiction est aussi vérifiée dans la requête pour éviter les actions simultanées.
        $statement = $this->app->db()->prepare(
            "UPDATE utilisateurs SET est_actif = ?, date_modification = CURRENT_TIMESTAMP
			 WHERE id = ? AND role = 'LIVREUR' AND est_actif <> ?
			 AND (? = 1 OR NOT EXISTS (
				SELECT 1 FROM affectations_livraison a
				JOIN demandes_livraison d ON d.id = a.id_demande_livraison
				WHERE a.id_livreur = utilisateurs.id AND a.est_active = 1
				AND d.etat IN ('AFFECTEE', 'RECUPEREE', 'EN_TRANSIT')
			 ))",
        );
        $valeur = (int) $etat;
        $statement->execute([$valeur, (int) $id, $valeur, $valeur]);
        if ($statement->rowCount() !== 1) {
            $this->app->redirect('/gestion/livreurs?erreur=etat');
            return;
        }
        \app\services\JournalAudit::enregistrer($this->app, $valeur === 1 ? 'compte_active' : 'compte_desactive', 'utilisateur', (int) $id);
        $this->app->redirect('/gestion/livreurs?succes=etat');
    }
    public function affecterLivreur($id): void
    {
        $row = (new DemandeLivraison())->trouverPourAffectation($this->app->db(), (int) $id);
        if ($row === null) {
            $this->error(404);
            return;
        }
        $statement = $this->app->db()->query(
            "SELECT id, 
			nom AS name 
			FROM utilisateurs 
			WHERE role = 'LIVREUR' 
			AND est_actif = 1 
			ORDER BY nom ",
        );
        $livreurs = $statement->fetchAll(\PDO::FETCH_ASSOC);
        $this->render('gestion/affectation_livreur', 'Affecter un livreur', 'management', [
            'row' => $row,
            'livreurs' => $livreurs,
        ]);
    }

    public function enregistrerAffectation($id): void
    {
        $id = (int) $id;
        $donnees = $this->app->request()->data;
        $jeton = $donnees->csrf_token;

        if (
            !is_string($jeton) ||
            !isset($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $jeton)
        ) {
            $this->error(403);
            return;
        }

        $idGestionnaire = (int) ($_SESSION['utilisateur']['id'] ?? 0);
        $idLivreur = filter_var($donnees->courier_id, FILTER_VALIDATE_INT);

        if ($idGestionnaire <= 0 || $idLivreur === false || $idLivreur <= 0) {
            $this->app->redirect('/gestion/demandes/' . $id . '/affecter?erreur=affectation');
            return;
        }

        $db = $this->app->db();

        try {
            $db->beginTransaction();

            (new DemandeLivraison())->affecter($db, $id, $idLivreur, $idGestionnaire);
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $this->app->redirect('/gestion/demandes/' . $id . '/affecter?erreur=affectation');
            return;
        }

        $this->app->redirect('/gestion/demandes/' . $id . '?succes=etat');
    }
    public function listeLivraisons(): void
    {
        $this->afficherListe('en_cours');
    }
    public function historiqueLivraisons(): void
    {
        $this->afficherListe('historique');
    }
}
