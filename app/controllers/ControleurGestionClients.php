<?php

namespace app\controllers;

use PDO;
use PDOException;
use app\services\OptionsListe;

class ControleurGestionClients extends ControleurBase
{
    public function liste(): void
    {
        $query = $this->app->request()->query;
        $options = new OptionsListe(
            $query,
            [
                'nom' => 'nom',
                'courriel' => 'courriel',
                'telephone' => 'telephone',
                'etat' => 'est_actif',
                'date' => 'date_creation',
            ],
            'nom',
            'asc',
        );
        $recherche = is_string($query->q) ? trim($query->q) : '';
        $where = " WHERE role = 'CLIENT'";
        $params = [];
        if ($recherche !== '') {
            $where .= ' AND (nom LIKE ? OR courriel LIKE ? OR telephone LIKE ?)';
            $params = array_fill(0, 3, '%' . $recherche . '%');
        }
        $options->filtrerDates($where, $params, 'date_creation');
        $compter = $this->app->db()->prepare('SELECT COUNT(*) FROM utilisateurs' . $where);
        $compter->execute($params);
        $total = (int) $compter->fetchColumn();
        $pages = max(1, (int) ceil($total / 10));
        $page = min($pages, max(1, is_scalar($query->page) ? (int) $query->page : 1));
        $lecture = $this->app
            ->db()
            ->prepare(
                'SELECT id, nom, courriel, telephone, est_actif, date_creation FROM utilisateurs' .
                    $where .
                    $options->ordreSql('id') .
                    ' LIMIT 10 OFFSET ' .
                    ($page - 1) * 10,
            );
        $lecture->execute($params);
        $clients = $lecture->fetchAll(PDO::FETCH_ASSOC);
        $this->render(
            'gestion/clients/liste',
            'Clients',
            'management',
            compact('clients', 'recherche', 'page', 'pages', 'total') + $options->vue($recherche),
        );
    }

    private function client(int $id): ?array
    {
        $lecture = $this->app->db()->prepare(
            "SELECT id, nom, courriel, telephone, est_actif, date_creation
             FROM utilisateurs WHERE id = ? AND role = 'CLIENT'",
        );
        $lecture->execute([$id]);
        $client = $lecture->fetch(PDO::FETCH_ASSOC);
        if ($client === false) {
            (new ControleurErreur($this->app))->pageIntrouvable();
            return null;
        }
        return $client;
    }

    public function detailClient($id): void
    {
        $client = $this->client((int) $id);
        if ($client === null) {
            return;
        }
        $lecture = $this->app
            ->db()
            ->prepare('SELECT COUNT(*) FROM demandes_livraison WHERE id_client = ?');
        $lecture->execute([(int) $id]);
        $nombreLivraisons = (int) $lecture->fetchColumn();
        $this->render(
            'gestion/clients/detail',
            'Fiche client',
            'management',
            compact('client', 'nombreLivraisons'),
        );
    }

    public function nouveau(): void
    {
        $this->formulaire(['nom' => '', 'courriel' => '', 'telephone' => '']);
    }

    public function modifier($id): void
    {
        $client = $this->client((int) $id);
        if ($client !== null) {
            $this->formulaire($client);
        }
    }

    private function formulaire(array $client, array $erreurs = []): void
    {
        $creation = !isset($client['id']);
        $this->render(
            'gestion/clients/formulaire',
            $creation ? 'Nouveau client' : 'Modifier le client',
            'management',
            compact('client', 'erreurs', 'creation'),
        );
    }

    public function creer(): void
    {
        $this->sauvegarder(null);
    }

    public function enregistrer($id): void
    {
        $client = $this->client((int) $id);
        if ($client !== null) {
            $this->sauvegarder($client);
        }
    }

    private function sauvegarder(?array $existant): void
    {
        $data = $this->app->request()->data;
        $client = [
            'nom' => trim((string) $data->name),
            'courriel' => mb_strtolower(trim((string) $data->email)),
            'telephone' => trim((string) $data->phone),
        ];
        if ($existant !== null) {
            $client['id'] = $existant['id'];
        }
        $erreurs = [];
        if (mb_strlen($client['nom']) < 2 || mb_strlen($client['nom']) > 100) {
            $erreurs['nom'] = 'Saisissez un nom de 2 à 100 caractères.';
        }
        if (
            !filter_var($client['courriel'], FILTER_VALIDATE_EMAIL) ||
            mb_strlen($client['courriel']) > 255
        ) {
            $erreurs['courriel'] = 'Saisissez une adresse e-mail valide.';
        }
        if (!preg_match('/^[0-9+(). -]{7,30}$/', $client['telephone'])) {
            $erreurs['telephone'] = 'Saisissez un téléphone valide de 7 à 30 caractères.';
        }
        $password = (string) $data->password;
        if (
            $existant === null &&
            (mb_strlen($password) < 8 ||
                strlen($password) > 72 ||
                strpos($password, "\0") !== false)
        ) {
            $erreurs['password'] =
                'Le mot de passe doit contenir au moins 8 caractères et au plus 72 octets.';
        }
        $doublon = $this->app
            ->db()
            ->prepare('SELECT id FROM utilisateurs WHERE courriel = ? AND id <> ?');
        $doublon->execute([$client['courriel'], $existant['id'] ?? 0]);
        if ($doublon->fetchColumn() !== false) {
            $erreurs['courriel'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if ($erreurs !== []) {
            $this->app->response()->status(422);
            $this->formulaire($client, $erreurs);
            return;
        }
        $db = $this->app->db();
        try {
            $db->beginTransaction();
            if ($existant === null) {
                $ecriture = $this->app->db()->prepare(
                    "INSERT INTO utilisateurs (nom, courriel, telephone, mot_de_passe_chiffre, role)
                     VALUES (?, ?, ?, ?, 'CLIENT')",
                );
                $ecriture->execute([
                    $client['nom'],
                    $client['courriel'],
                    $client['telephone'],
                    password_hash($password, PASSWORD_DEFAULT),
                ]);
                $id = (int) $this->app->db()->lastInsertId();
                \app\services\JournalAudit::enregistrer($this->app, 'role_attribue_client', 'utilisateur', $id);
            } else {
                $ecriture = $this->app->db()->prepare(
                    "UPDATE utilisateurs SET nom = ?, courriel = ?, telephone = ?,
                     date_modification = CURRENT_TIMESTAMP WHERE id = ? AND role = 'CLIENT'",
                );
                $id = (int) $existant['id'];
                $ecriture->execute([
                    $client['nom'],
                    $client['courriel'],
                    $client['telephone'],
                    $id,
                ]);
            }
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            // Une création simultanée peut prendre la même adresse après la validation.
            $this->app->response()->status(409);
            $this->formulaire($client, [
                'general' => 'Enregistrement impossible. Vérifiez notamment l’unicité de l’e-mail.',
            ]);
            return;
        }
        $this->app->redirect('/gestion/clients/' . $id . '?succes=enregistrement');
    }

    private function estLie(int $id): bool
    {
        $lecture = $this->app->db()->prepare(
            'SELECT EXISTS(SELECT 1 FROM demandes_livraison WHERE id_client = ?)
                 OR EXISTS(SELECT 1 FROM historique_etats_livraison WHERE id_utilisateur = ?)
                 OR EXISTS(SELECT 1 FROM affectations_livraison WHERE id_livreur = ? OR id_gestionnaire = ?)',
        );
        $lecture->execute([$id, $id, $id, $id]);
        return (bool) $lecture->fetchColumn();
    }

    public function confirmation($id): void
    {
        $client = $this->client((int) $id);
        if ($client !== null) {
            $lie = $this->estLie((int) $id);
            $erreur = '';
            $this->render(
                'gestion/clients/supprimer',
                'Supprimer le client',
                'management',
                compact('client', 'lie', 'erreur'),
            );
        }
    }

    public function supprimer($id): void
    {
        $client = $this->client((int) $id);
        if ($client === null) {
            return;
        }
        $lie = $this->estLie((int) $id);
        $confirme = $this->app->request()->data->confirmation === 'oui';
        if ($lie || !$confirme) {
            $erreur = $lie
                ? 'Suppression refusée : ce client possède des données liées.'
                : 'Cochez la confirmation avant de supprimer le compte.';
            $this->app->response()->status($lie ? 409 : 422);
            $this->render(
                'gestion/clients/supprimer',
                'Supprimer le client',
                'management',
                compact('client', 'lie', 'erreur'),
            );
            return;
        }

        $db = $this->app->db();
        try {
            $db->beginTransaction();
            $suppression = $db->prepare(
                "DELETE FROM utilisateurs WHERE id = ? AND role = 'CLIENT'
                 AND NOT EXISTS(SELECT 1 FROM demandes_livraison WHERE id_client = utilisateurs.id)
                 AND NOT EXISTS(SELECT 1 FROM historique_etats_livraison WHERE id_utilisateur = utilisateurs.id)
                 AND NOT EXISTS(SELECT 1 FROM affectations_livraison
                     WHERE id_livreur = utilisateurs.id OR id_gestionnaire = utilisateurs.id)"
            );
            $suppression->execute([(int) $id]);
            if ($suppression->rowCount() !== 1) {
                throw new \RuntimeException('La suppression du client a échoué.');
            }
            \app\services\JournalAudit::enregistrer(
                $this->app,
                'utilisateur_supprime',
                'utilisateur',
                (int) $id
            );
            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->app->response()->status(409);
            $lie = true;
            $erreur = 'Suppression impossible : des données liées doivent être conservées.';
            $this->render(
                'gestion/clients/supprimer',
                'Supprimer le client',
                'management',
                compact('client', 'lie', 'erreur'),
            );
            return;
        }
        $this->app->redirect('/gestion/clients?succes=suppression');
    }
}
