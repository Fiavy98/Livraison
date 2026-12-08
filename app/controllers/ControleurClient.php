<?php

namespace app\controllers;

class ControleurClient extends ControleurBase
{
    public function tableauDeBord(): void
    {
        $this->afficherTableauDeBord('client');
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
