<?php

namespace app\controllers;

class ControleurAdministration extends ControleurBase
{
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
        try {
            $statement = $this->app->db()->prepare(
                'INSERT INTO utilisateurs (nom, courriel, telephone, mot_de_passe_chiffre, role, est_actif)
                 VALUES (?, ?, ?, ?, ?, 1)',
            );
            $statement->execute([
                $nom,
                $email,
                $telephone,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
            ]);
        } catch (\PDOException $exception) {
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
        $statement = $this->app->db()->prepare(
            "UPDATE utilisateurs SET est_actif = ?, date_modification = CURRENT_TIMESTAMP
             WHERE id = ? AND role IN ('GESTIONNAIRE', 'LIVREUR') AND est_actif <> ?
             AND (? = 1 OR NOT EXISTS (
                 SELECT 1 FROM affectations_livraison a
                 JOIN demandes_livraison d ON d.id = a.id_demande_livraison
                 WHERE a.id_livreur = utilisateurs.id AND a.est_active = 1
                 AND d.etat IN ('AFFECTEE', 'RECUPEREE', 'EN_TRANSIT')
             ))",
        );
        $valeur = (int) $etat;
        $statement->execute([$valeur, (int) $id, $valeur, $valeur]);
        $this->app->redirect(
            '/admin/personnel?' . ($statement->rowCount() === 1 ? 'succes=etat' : 'erreur=etat'),
        );
    }
}
