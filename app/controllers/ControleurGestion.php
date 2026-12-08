<?php

namespace app\controllers;

use app\services\OptionsListe;

class ControleurGestion extends ControleurBase
{
    public function tableauDeBord(): void
    {
        // Les indicateurs portent sur toutes les demandes, même lorsqu'un filtre est actif.
        $statistiques = $this->app
            ->db()
            ->query(
                "SELECT
				COALESCE(SUM(CASE WHEN etat = 'EN_ATTENTE' THEN 1 ELSE 0 END), 0) AS pending,
				COALESCE(SUM(CASE WHEN etat IN ('ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT') THEN 1 ELSE 0 END), 0) AS active,
				COALESCE(SUM(CASE WHEN etat IN ('LIVREE', 'ECHEC') THEN 1 ELSE 0 END), 0) AS done
			 FROM demandes_livraison",
            )
            ->fetch(\PDO::FETCH_ASSOC);

        $query = $this->app->request()->query;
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

        $sql = 'SELECT d.id, d.code_suivi AS tracking_code,
				d.nom_destinataire AS recipient_name,
				d.adresse_destination AS destination_address,
				d.etat AS status, d.date_creation AS created_at,
				u.nom AS courier_name
			FROM demandes_livraison d
			LEFT JOIN affectations_livraison a ON a.id_demande_livraison = d.id AND a.est_active = 1
			LEFT JOIN utilisateurs u ON u.id = a.id_livreur
			WHERE 1 = 1';
        $params = [];
        if ($search !== '') {
            $sql .=
                ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
            $terme = '%' . $search . '%';
            array_push($params, $terme, $terme, $terme);
        }
        if ($status !== '') {
            $sql .= ' AND d.etat = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY d.date_creation DESC, d.id DESC LIMIT 10';
        $statement = $this->app->db()->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);

        $this->render(
            'gestion/tableau_de_bord',
            'Tableau de bord',
            'management',
            compact('rows', 'search', 'status', 'statistiques'),
        );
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

        $from = ' FROM demandes_livraison d
			LEFT JOIN affectations_livraison a ON a.id_demande_livraison = d.id AND a.est_active = 1
			LEFT JOIN utilisateurs u ON u.id = a.id_livreur WHERE 1 = 1';
        if ($type === 'attente') {
            $from .= " AND d.etat = 'EN_ATTENTE'";
        } elseif ($type === 'en_cours') {
            $from .= " AND d.etat IN ('ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT')";
        } elseif ($type === 'historique') {
            $from .= " AND d.etat IN ('LIVREE', 'ECHEC')";
        }

        $params = [];
        if ($search !== '') {
            $from .=
                ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
            $terme = '%' . $search . '%';
            array_push($params, $terme, $terme, $terme);
        }
        if ($status !== '') {
            $from .= ' AND d.etat = ?';
            $params[] = $status;
        }

        $options->filtrerDates($from, $params);
        // Compter avant de limiter les résultats pour calculer la pagination.
        $count = $this->app->db()->prepare('SELECT COUNT(*)' . $from);
        $count->execute($params);
        $totalRows = (int) $count->fetchColumn();
        $perPage = 10;
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $pageParam = $query->page;
        $page = is_scalar($pageParam) ? (int) $pageParam : 1;
        $page = min($totalPages, max(1, $page));
        $offset = ($page - 1) * $perPage;

        $sql =
            'SELECT d.id, d.code_suivi AS tracking_code,
			d.nom_destinataire AS recipient_name, d.adresse_destination AS destination_address,
			d.etat AS status, d.date_creation AS created_at, u.nom AS courier_name' .
            $from .
            $options->ordreSql() .
            ' LIMIT ' .
            $perPage .
            ' OFFSET ' .
            $offset;
        $statement = $this->app->db()->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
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
        $sql = '
        SELECT
            d.id,
            d.code_suivi AS tracking_code,
            d.adresse_collecte AS pickup_address,
            d.adresse_destination AS destination_address,
            d.nom_destinataire AS recipient_name,
            d.telephone_destinataire AS recipient_phone,
            d.description_colis AS package_description,
            d.poids AS weight,
            d.etat AS status,
            d.date_creation AS created_at,
            client.nom AS client_name,
            livreur.nom AS courier_name
        FROM demandes_livraison d
        JOIN utilisateurs client
            ON client.id = d.id_client
        LEFT JOIN affectations_livraison a
            ON a.id_demande_livraison = d.id
            AND a.est_active = 1
        LEFT JOIN utilisateurs livreur
            ON livreur.id = a.id_livreur
        WHERE d.id = ?
    ';

        $statement = $this->app->db()->prepare($sql);
        $statement->execute([(int) $id]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);

        if ($row === false) {
            $this->error(404);
            return;
        }

        $sqlHistorique = '
        SELECT
            nouvel_etat AS status,
            date_changement AS date,
            commentaire AS note
        FROM historique_etats_livraison
        WHERE id_demande_livraison = ?
        ORDER BY date_changement ASC, id ASC
    ';

        $historique = $this->app->db()->prepare($sqlHistorique);
        $historique->execute([(int) $id]);
        $row['history'] = $historique->fetchAll(\PDO::FETCH_ASSOC);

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
        $this->app->redirect('/gestion/livreurs?succes=etat');
    }
    public function affecterLivreur($id): void
    {
        $statement = $this->app->db()->prepare(
            'SELECT 
			id,
			code_suivi AS tracking_code,
			adresse_collecte AS pickup_address,
			adresse_destination AS destination_address,
			etat AS status
			FROM demandes_livraison
			WHERE id = ? ',
        );
        $statement->execute([(int) $id]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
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

            // Vérifier que le livreur existe et que son compte est actif.
            $livreur = $db->prepare(
                "SELECT id FROM utilisateurs
             WHERE id = ? AND role = 'LIVREUR' AND est_actif = 1",
            );
            $livreur->execute([$idLivreur]);

            if ($livreur->fetch() === false) {
                throw new \RuntimeException('Livreur indisponible.');
            }

            // Changer uniquement une demande encore acceptée.
            $demande = $db->prepare(
                "UPDATE demandes_livraison
             SET etat = 'AFFECTEE', date_modification = CURRENT_TIMESTAMP
             WHERE id = ? AND etat = 'ACCEPTEE'",
            );
            $demande->execute([$id]);

            if ($demande->rowCount() !== 1) {
                throw new \RuntimeException('La demande ne peut pas être affectée.');
            }

            $affectation = $db->prepare(
                'INSERT INTO affectations_livraison
                (id_demande_livraison, id_livreur, id_gestionnaire, est_active)
             VALUES (?, ?, ?, 1)',
            );
            $affectation->execute([$id, $idLivreur, $idGestionnaire]);

            $historique = $db->prepare(
                'INSERT INTO historique_etats_livraison
                (id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire)
             VALUES (?, ?, ?, ?, ?)',
            );
            $historique->execute([
                $id,
                'ACCEPTEE',
                'AFFECTEE',
                $idGestionnaire,
                'Livreur affecté à la demande.',
            ]);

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
