<?php

namespace app\controllers;

class ControleurAdministration extends ControleurBase
{
    public function journal(): void
    {
        $query = $this->app->request()->query;
        $action = is_string($query->action) ? trim($query->action) : '';
        $utilisateur = is_string($query->utilisateur) ? trim($query->utilisateur) : '';
        $debut = is_string($query->debut) ? trim($query->debut) : '';
        $fin = is_string($query->fin) ? trim($query->fin) : '';

        $validerDate = static function (string $date): string {
            if ($date === '') {
                return '';
            }
            $parsed = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                ? \DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
            return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : '';
        };
        $debut = $validerDate($debut);
        $fin = $validerDate($fin);

        $conditions = [];
        $params = [];
        if ($action !== '') {
            $conditions[] = 'a.action = ?';
            $params[] = $action;
        }
        if ($utilisateur !== '') {
            $conditions[] = '(u.nom LIKE ? OR u.courriel LIKE ? OR CAST(a.utilisateur_id AS TEXT) LIKE ?)';
            $motif = '%' . $utilisateur . '%';
            array_push($params, $motif, $motif, $motif);
        }
        if ($debut !== '') {
            $conditions[] = 'date(a.date_creation) >= ?';
            $params[] = $debut;
        }
        if ($fin !== '') {
            $conditions[] = 'date(a.date_creation) <= ?';
            $params[] = $fin;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $db = $this->app->db();
        $count = $db->prepare(
            'SELECT COUNT(*) FROM AuditLog a LEFT JOIN utilisateurs u ON u.id = a.utilisateur_id' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $parPage = 20;
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min($pages, max(1, is_scalar($query->page) ? (int) $query->page : 1));
        $lecture = $db->prepare(
            'SELECT a.id, a.utilisateur_id, a.action, a.ressource, a.ressource_id,
                    a.adresse_ip, a.user_agent, a.date_creation,
                    u.nom AS nom_utilisateur, u.courriel AS courriel_utilisateur
             FROM AuditLog a
             LEFT JOIN utilisateurs u ON u.id = a.utilisateur_id' .
                $where .
                ' ORDER BY a.date_creation DESC, a.id DESC LIMIT ' . $parPage .
                ' OFFSET ' . (($page - 1) * $parPage)
        );
        $lecture->execute($params);
        $journal = $lecture->fetchAll(\PDO::FETCH_ASSOC);
        $actions = $db->query('SELECT DISTINCT action FROM AuditLog ORDER BY action')
            ->fetchAll(\PDO::FETCH_COLUMN);
        $filtres = compact('action', 'utilisateur', 'debut', 'fin');

        $this->render(
            'administration/journal',
            'Journal des actions sensibles',
            'management',
            compact('journal', 'actions', 'filtres', 'page', 'pages', 'total')
        );
    }

    public function personnel(): void
    {
        $personnel = $this->app
            ->db()
            ->query(
                "SELECT id, nom, courriel, telephone, role, est_actif FROM utilisateurs
             WHERE role <> 'CLIENT' ORDER BY role, nom, id",
            )
            ->fetchAll(\PDO::FETCH_ASSOC);
        $this->render(
            'administration/personnel',
            'Administration du personnel',
            'management',
            compact('personnel'),
        );
    }

    public function creerCompte(): void
    {
        $data = $this->app->request()->data;
        $nom = trim((string) $data->name);
        $email = mb_strtolower(trim((string) $data->email));
        $telephone = trim((string) $data->phone);
        $password = (string) $data->password;
        $role = (string) $data->role;
        if (
            mb_strlen($nom) < 2 ||
            mb_strlen($nom) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            mb_strlen($email) > 255 ||
            !preg_match('/^[0-9+(). -]{7,30}$/', $telephone) ||
            mb_strlen($password) < 8 ||
            strlen($password) > 72 ||
            !in_array($role, ['GESTIONNAIRE', 'LIVREUR'], true)
        ) {
            $this->app->redirect('/admin/personnel?erreur=validation');
            return;
        }

        $db = $this->app->db();
        try {
            $db->beginTransaction();
            $statement = $db->prepare(
                'INSERT INTO utilisateurs (nom, courriel, telephone, mot_de_passe_chiffre, role, est_actif)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            $statement->execute([
                $nom,
                $email,
                $telephone,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
            ]);
            $id = (int) $db->lastInsertId();
            \app\services\JournalAudit::enregistrer($this->app, 'role_attribue_' . strtolower($role), 'utilisateur', $id);
            $db->commit();
        } catch (\PDOException $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->app->redirect('/admin/personnel?erreur=creation');
            return;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->app->redirect('/admin/personnel?erreur=creation');
            return;
        }
        $this->app->redirect('/admin/personnel?succes=creation');
    }

    public function modifierEtat($id): void
    {
        $etat = $this->app->request()->data->est_actif;
        if (!is_string($etat) || !in_array($etat, ['0', '1'], true)) {
            $this->app->redirect('/admin/personnel?erreur=etat');
            return;
        }
        // Seuls les comptes du personnel opérationnel peuvent être modifiés ici.
        $db = $this->app->db();
        $valeur = (int) $etat;
        try {
            $db->beginTransaction();
            $statement = $db->prepare(
                "UPDATE utilisateurs SET est_actif = ?, date_modification = CURRENT_TIMESTAMP
                 WHERE id = ? AND role IN ('GESTIONNAIRE', 'LIVREUR') AND est_actif <> ?
                 AND (? = 1 OR NOT EXISTS (
                     SELECT 1 FROM affectations_livraison a
                     JOIN demandes_livraison d ON d.id = a.id_demande_livraison
                     WHERE a.id_livreur = utilisateurs.id AND a.est_active = 1
                     AND d.etat IN ('AFFECTEE', 'RECUPEREE', 'EN_TRANSIT')
                 ))"
            );
            $statement->execute([$valeur, (int) $id, $valeur, $valeur]);
            if ($statement->rowCount() !== 1) {
                $db->rollBack();
                $this->app->redirect('/admin/personnel?erreur=etat');
                return;
            }
            \app\services\JournalAudit::enregistrer(
                $this->app,
                $valeur === 1 ? 'compte_active' : 'compte_desactive',
                'utilisateur',
                (int) $id
            );
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->app->redirect('/admin/personnel?erreur=etat');
            return;
        }
        $this->app->redirect('/admin/personnel?succes=etat');
    }
}
