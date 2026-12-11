<?php

namespace app\controllers;

class ControleurAuthentification extends ControleurBase
{
    public function accueil(): void
    {
        parent::home();
    }
    public function inscription(): void
    {
        parent::auth('register');
    }
    public function connexion(): void
    {
        parent::auth('login');
    }
    public function composants(): void
    {
        parent::components();
    }

    public function deconnexion(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        $this->app->redirect('/connexion?deconnexion=succes');
    }

    public function traiterConnexion(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $now = time();
        $lockedUntil = (int) ($_SESSION['connexion_verrou_jusqua'] ?? 0);
        if ($lockedUntil > $now) {
            $this->app->redirect('/connexion?erreur=verrouille&attente=' . ($lockedUntil - $now));
            return;
        }
        if ($lockedUntil > 0) {
            unset($_SESSION['connexion_verrou_jusqua'], $_SESSION['tentatives_connexion']);
        }

        $email = mb_strtolower(trim((string) $this->app->request()->data->email));
        $password = (string) $this->app->request()->data->password;
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            mb_strlen($email) > 255 ||
            $password === ''
        ) {
            $this->refuserConnexion();
            return;
        }

        try {
            $statement = $this->app->db()->prepare(
                'SELECT id, nom, courriel, mot_de_passe_chiffre, role, est_actif
                 FROM utilisateurs WHERE courriel = ? LIMIT 1',
            );
            $statement->execute([$email]);
            $utilisateur = $statement->fetch();
        } catch (\Throwable $exception) {
            $utilisateur = false;
        }

        if (
            $utilisateur === false ||
            (int) $utilisateur['est_actif'] !== 1 ||
            !password_verify($password, $utilisateur['mot_de_passe_chiffre'])
        ) {
            $this->refuserConnexion();
            return;
        }

        unset($_SESSION['tentatives_connexion'], $_SESSION['connexion_verrou_jusqua']);
        session_regenerate_id(true);
        unset($utilisateur['mot_de_passe_chiffre']);
        $_SESSION['utilisateur'] = $utilisateur;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $role = strtoupper((string) $utilisateur['role']);
        $destinations = [
            'CLIENT' => '/client',
            'GESTIONNAIRE' => '/gestion',
            'LIVREUR' => '/livreur/missions',
            'ADMINISTRATEUR' => '/gestion',
        ];
        $this->app->redirect($destinations[$role] ?? '/connexion?erreur=role');
    }

    private function refuserConnexion(): void
    {
        $_SESSION['tentatives_connexion'] = (int) ($_SESSION['tentatives_connexion'] ?? 0) + 1;
        $tentatives = $_SESSION['tentatives_connexion'];
        if ($tentatives >= 3) {
            $_SESSION['connexion_verrou_jusqua'] = time() + 300;
            $this->app->redirect('/connexion?erreur=verrouille&attente=300');
            return;
        }
        $parametreTentatives = $tentatives === 2 ? '&restantes=1' : '';
        $this->app->redirect('/connexion?erreur=identifiants' . $parametreTentatives);
    }

    public function traiterInscription(): void
    {
        $nom = trim((string) $this->app->request()->data->name);
        $email = mb_strtolower(trim((string) $this->app->request()->data->email));
        $telephone = trim((string) $this->app->request()->data->phone);
        $password = (string) $this->app->request()->data->password;
        $passwordConfirmation = (string) $this->app->request()->data->password_confirmation;

        if (
            $nom === '' ||
            $email === '' ||
            $telephone === '' ||
            $password === '' ||
            $passwordConfirmation === ''
        ) {
            $this->app->redirect('/inscription?erreur=champs');
            return;
        }
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $this->app->redirect('/inscription?erreur=nom');
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            $this->app->redirect('/inscription?erreur=email');
            return;
        }
        if (!preg_match('/^[0-9+(). -]{7,30}$/', $telephone)) {
            $this->app->redirect('/inscription?erreur=telephone');
            return;
        }
        if (mb_strlen($password) < 8) {
            $this->app->redirect('/inscription?erreur=motdepasse');
            return;
        }
        if (!hash_equals($password, $passwordConfirmation)) {
            $this->app->redirect('/inscription?erreur=confirmation');
            return;
        }

        try {
            $verifier = $this->app
                ->db()
                ->prepare('SELECT id FROM utilisateurs WHERE courriel = ? LIMIT 1');
            $verifier->execute([$email]);
            if ($verifier->fetch() !== false) {
                $this->app->redirect('/inscription?erreur=email_existe');
                return;
            }
            $statement = $this->app->db()->prepare(
                'INSERT INTO utilisateurs
                 (nom, courriel, telephone, mot_de_passe_chiffre, role, est_actif)
                 VALUES (?, ?, ?, ?, ?, 1)',
            );
            $statement->execute([
                $nom,
                $email,
                $telephone,
                password_hash($password, PASSWORD_DEFAULT),
                'CLIENT',
            ]);
        } catch (\Throwable $exception) {
            $this->app->redirect('/inscription?erreur=serveur');
            return;
        }
        $this->app->redirect('/connexion?inscription=succes');
    }
    public function motDePasseOublie(): void
{
    $this->render(
        'authentification/mot_de_passe_oublie',
        'Mot de passe oublié'
    );
}


public function traiterMotDePasseOublie(): void
{
    $email = mb_strtolower(trim(
        (string) $this->app->request()->data->email
    ));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->app->redirect('/mot-de-passe-oublie?erreur=email');
        return;
    }

    try {
        $statement = $this->app->db()->prepare(
            'SELECT id FROM utilisateurs WHERE courriel = ? LIMIT 1'
        );
        $statement->execute([$email]);
        $utilisateur = $statement->fetch();
    } catch (\Throwable $exception) {
        $this->app->redirect('/mot-de-passe-oublie?erreur=serveur');
        return;
    }

    if ($utilisateur === false) {
        $this->app->redirect('/mot-de-passe-oublie?erreur=introuvable');
        return;
    }

    $_SESSION['email_reinitialisation'] = $email;
    $this->app->redirect('/mot-de-passe-oublie?compte=trouve');
}

public function envoyerLienReinitialisation(): void
{
    if (empty($_SESSION['email_reinitialisation'])) {
        $this->app->redirect('/mot-de-passe-oublie');
        return;
    }

    unset($_SESSION['email_reinitialisation']);
    $this->app->redirect('/mot-de-passe-oublie?demande=envoyee');
}

public function nouveauMotDePasse(): void
{
    $this->render(
        'authentification/nouveau_mot_de_passe',
        'Nouveau mot de passe'
    );
}

}
