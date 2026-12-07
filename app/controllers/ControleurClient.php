<?php

namespace app\controllers;

class ControleurClient extends ControleurBase
{
    public function tableauDeBord(): void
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

        $query = $this->app->request()->query;
        $search = is_string($query->q) ? trim($query->q) : '';
        $status = is_string($query->statut) ? strtoupper(trim($query->statut)) : '';

        $sql = 'SELECT d.id, d.code_suivi, d.nom_destinataire, d.adresse_destination,
		        d.etat, d.date_creation, u.nom AS livreur_name
		 FROM demandes_livraison d
		 LEFT JOIN affectations_livraison a
		   ON a.id_demande_livraison = d.id AND a.est_active = 1
		 LEFT JOIN utilisateurs u ON u.id = a.id_livreur
		 WHERE d.id_client = ?';
        $params = [$userId];

        if (
            in_array(
                $status,
                [
                    'EN_ATTENTE',
                    'ACCEPTEE',
                    'REFUSEE',
                    'ANNULEE',
                    'AFFECTEE',
                    'RECUPEREE',
                    'EN_TRANSIT',
                    'LIVREE',
                    'ECHEC',
                ],
                true,
            )
        ) {
            $sql .= ' AND d.etat = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .=
                ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
            $needle = '%' . $search . '%';
            $params[] = $needle;
            $params[] = $needle;
            $params[] = $needle;
        }

        $countSql = 'SELECT COUNT(*) FROM demandes_livraison d WHERE d.id_client = ?';
        $countParams = [$userId];
        if (
            in_array(
                $status,
                [
                    'EN_ATTENTE',
                    'ACCEPTEE',
                    'REFUSEE',
                    'ANNULEE',
                    'AFFECTEE',
                    'RECUPEREE',
                    'EN_TRANSIT',
                    'LIVREE',
                    'ECHEC',
                ],
                true,
            )
        ) {
            $countSql .= ' AND d.etat = ?';
            $countParams[] = $status;
        }
        if ($search !== '') {
            $countSql .=
                ' AND (d.code_suivi LIKE ? OR d.nom_destinataire LIKE ? OR d.adresse_destination LIKE ?)';
            $needle = '%' . $search . '%';
            $countParams[] = $needle;
            $countParams[] = $needle;
            $countParams[] = $needle;
        }

        $countStatement = $this->app->db()->prepare($countSql);
        $countStatement->execute($countParams);
        $totalRows = (int) $countStatement->fetchColumn();

        $perPage = 10;
        $page = max(1, is_scalar($query->page) ? (int) $query->page : 1);
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql .= ' ORDER BY d.date_creation DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
        $statement = $this->app->db()->prepare($sql);
        $statement->execute($params);
        $rows = [];
        foreach ($statement->fetchAll() as $row) {
            $rows[] = [
                'id' => (int) $row['id'],
                'tracking_code' => $row['code_suivi'],
                'recipient_name' => $row['nom_destinataire'],
                'destination_address' => $row['adresse_destination'],
                'status' => $row['etat'],
                'courier_name' => $row['livreur_name'],
                'created_at' => $row['date_creation'],
            ];
        }

        $stats = $this->app->db()->prepare(
            "SELECT
			 COALESCE(SUM(CASE WHEN etat = 'EN_ATTENTE' THEN 1 ELSE 0 END), 0) AS pending,
			 COALESCE(SUM(CASE WHEN etat IN ('ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT') THEN 1 ELSE 0 END), 0) AS active,
			 COALESCE(SUM(CASE WHEN etat IN ('LIVREE', 'ECHEC') THEN 1 ELSE 0 END), 0) AS done
			 FROM demandes_livraison WHERE id_client = ?",
        );
        $stats->execute([$userId]);
        $statistiques = $stats->fetch(\PDO::FETCH_ASSOC);
        $this->render(
            'client/tableau_de_bord',
            'Tableau de bord',
            'client',
            compact(
                'rows',
                'search',
                'status',
                'page',
                'totalPages',
                'totalRows',
                'perPage',
                'statistiques',
            ),
        );
    }

    public function profil(): void
    {
        parent::profile();
    }
    public function pageModifierProfil(): void
    {
        parent::profileEdit();
    }
    public function pageModifierMotDePasse(): void
    {
        parent::profilePasswordEdit();
    }

    public function modifierProfil(): void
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

        $nom = trim((string) $this->app->request()->data->name);
        $email = mb_strtolower(trim((string) $this->app->request()->data->email));
        $telephone = trim((string) $this->app->request()->data->phone);

        if (
            mb_strlen($nom) < 2 ||
            mb_strlen($nom) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            mb_strlen($email) > 255 ||
            !preg_match('/^[0-9+(). -]{7,30}$/', $telephone)
        ) {
            $this->app->redirect('/client/profil/modifier?erreur=validation');
            return;
        }

        try {
            $verifier = $this->app
                ->db()
                ->prepare('SELECT id FROM utilisateurs WHERE courriel = ? AND id <> ? LIMIT 1');
            $verifier->execute([$email, $userId]);
            if ($verifier->fetch() !== false) {
                $this->app->redirect('/client/profil/modifier?erreur=email_existe');
                return;
            }

            $statement = $this->app->db()->prepare(
                'UPDATE utilisateurs
				 SET nom = ?, courriel = ?, telephone = ?, date_modification = CURRENT_TIMESTAMP
				 WHERE id = ?',
            );
            $statement->execute([$nom, $email, $telephone, $userId]);
        } catch (\Throwable $exception) {
            $this->app->redirect('/client/profil/modifier?erreur=serveur');
            return;
        }

        $_SESSION['utilisateur']['nom'] = $nom;
        $_SESSION['utilisateur']['courriel'] = $email;
        $_SESSION['utilisateur']['telephone'] = $telephone;
        $this->app->redirect('/client/profil?profil=succes');
    }

    public function modifierMotDePasse(): void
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

        $currentPassword = (string) $this->app->request()->data->current_password;
        $newPassword = (string) $this->app->request()->data->new_password;
        $confirmation = (string) $this->app->request()->data->password_confirmation;

        try {
            $statement = $this->app
                ->db()
                ->prepare('SELECT mot_de_passe_chiffre FROM utilisateurs WHERE id = ? LIMIT 1');
            $statement->execute([$userId]);
            $utilisateur = $statement->fetch();
        } catch (\Throwable $exception) {
            $utilisateur = false;
        }

        if (
            $utilisateur === false ||
            !password_verify($currentPassword, $utilisateur['mot_de_passe_chiffre']) ||
            mb_strlen($newPassword) < 8 ||
            !hash_equals($newPassword, $confirmation)
        ) {
            $this->app->redirect('/client/mot-de-passe?erreur=motdepasse');
            return;
        }

        try {
            $update = $this->app->db()->prepare(
                'UPDATE utilisateurs
				 SET mot_de_passe_chiffre = ?, date_modification = CURRENT_TIMESTAMP
				 WHERE id = ?',
            );
            $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
        } catch (\Throwable $exception) {
            $this->app->redirect('/client/profil/modifier?erreur=serveur');
            return;
        }

        $this->app->redirect('/client/profil?motdepasse=succes');
    }
}
