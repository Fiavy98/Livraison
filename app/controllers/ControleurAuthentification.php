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
            \app\services\JournalAudit::enregistrer($this->app, 'connexion_echouee', 'authentification');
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
        \app\services\JournalAudit::enregistrer($this->app, 'connexion_echouee', 'authentification');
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
        $this->render('authentification/mot_de_passe_oublie', 'Mot de passe oublié');
    }

    public function traiterMotDePasseOublie(): void
    {
        $email = mb_strtolower(trim((string) $this->app->request()->data->email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            $this->app->redirect('/mot-de-passe-oublie?erreur=email');
            return;
        }

        unset($_SESSION['jeton_reinitialisation_lien']);
        $_SESSION['email_reinitialisation'] = $email;
        $this->app->redirect('/mot-de-passe-oublie?demande=confirmation');
    }

    public function envoyerLienReinitialisation(): void
    {
        $email = (string) ($_SESSION['email_reinitialisation'] ?? '');
        if ($email === '') {
            $this->app->redirect('/mot-de-passe-oublie');
            return;
        }

        $jeton = bin2hex(random_bytes(32));
        $db = $this->app->db();
        if (time() - (int) ($_SESSION['dernier_envoi_reinitialisation'] ?? 0) < 60) {
            unset($_SESSION['email_reinitialisation']);
            $this->app->redirect('/mot-de-passe-oublie?demande=envoyee');
            return;
        }
        $_SESSION['dernier_envoi_reinitialisation'] = time();

        try {
            $statement = $db->prepare(
                'SELECT id FROM utilisateurs WHERE courriel = ? AND est_actif = 1 LIMIT 1'
            );
            $statement->execute([$email]);
            $utilisateur = $statement->fetch();

            if ($utilisateur === false) {
                unset($_SESSION['email_reinitialisation']);
                $this->app->redirect('/mot-de-passe-oublie?demande=envoyee');
                return;
            }

            $db->beginTransaction();
            $limite = $db->prepare("SELECT 1 FROM jetons_reinitialisation
                WHERE id_utilisateur = ? AND date_creation > datetime('now', '-60 seconds')");
            $limite->execute([(int) $utilisateur['id']]);
            if ($limite->fetchColumn()) {
                $db->commit();
                unset($_SESSION['email_reinitialisation']);
                $this->app->redirect('/mot-de-passe-oublie?demande=envoyee');
                return;
            }
            $db->prepare('DELETE FROM jetons_reinitialisation WHERE id_utilisateur = ?')
                ->execute([(int) $utilisateur['id']]);
            $db->prepare(
                "INSERT INTO jetons_reinitialisation (id_utilisateur, jeton_hash, expire_le)
                 VALUES (?, ?, datetime('now', '+30 minutes'))"
            )->execute([
                (int) $utilisateur['id'],
                hash('sha256', $jeton),
            ]);
            $base = rtrim((string) $this->app->get('flight.base_url'), '/');
            \app\services\CourrierReinitialisation::envoyer($email, $base . '/nouveau-mot-de-passe?jeton=' . $jeton);
            $db->commit();
            unset($_SESSION['email_reinitialisation'], $_SESSION['jeton_reinitialisation_lien']);
            $this->app->redirect('/mot-de-passe-oublie?demande=envoyee');
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->app->redirect('/mot-de-passe-oublie?erreur=serveur');
        }
    }

    public function nouveauMotDePasse(): void
    {
        $param = $this->app->request()->query->jeton;
        $jeton = is_string($param) ? trim($param) : '';
        $valide = $jeton !== '' && $this->lireJetonReinitialisation($jeton) !== false;

        $this->render(
            'authentification/nouveau_mot_de_passe',
            'Nouveau mot de passe',
            'public',
            ['jeton' => $valide ? $jeton : '', 'jetonValide' => $valide]
        );
    }

    public function traiterNouveauMotDePasse(): void
    {
        $jeton = trim((string) $this->app->request()->data->jeton);
        $password = (string) $this->app->request()->data->password;
        $confirmation = (string) $this->app->request()->data->password_confirmation;

        if ($jeton === '' || $this->lireJetonReinitialisation($jeton) === false) {
            $this->app->redirect('/nouveau-mot-de-passe?erreur=jeton');
            return;
        }
        if (mb_strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) {
            $this->app->redirect('/nouveau-mot-de-passe?jeton=' . rawurlencode($jeton) . '&erreur=motdepasse');
            return;
        }
        if (!hash_equals($password, $confirmation)) {
            $this->app->redirect('/nouveau-mot-de-passe?jeton=' . rawurlencode($jeton) . '&erreur=confirmation');
            return;
        }

        $db = $this->app->db();
        try {
            $db->beginTransaction();
            $statement = $db->prepare(
                "SELECT j.id, j.id_utilisateur FROM jetons_reinitialisation j
                 JOIN utilisateurs u ON u.id = j.id_utilisateur
                 WHERE j.jeton_hash = ? AND j.expire_le > CURRENT_TIMESTAMP AND u.est_actif = 1 LIMIT 1"
            );
            $statement->execute([hash('sha256', $jeton)]);
            $jetonEnregistre = $statement->fetch();

            if ($jetonEnregistre === false) {
                $db->rollBack();
                $this->app->redirect('/nouveau-mot-de-passe?erreur=jeton');
                return;
            }

            $db->prepare(
                'UPDATE utilisateurs
                 SET mot_de_passe_chiffre = ?, date_modification = CURRENT_TIMESTAMP
                 WHERE id = ?'
            )->execute([
                password_hash($password, PASSWORD_DEFAULT),
                (int) $jetonEnregistre['id_utilisateur'],
            ]);
            $db->prepare('DELETE FROM jetons_reinitialisation WHERE id = ?')
                ->execute([(int) $jetonEnregistre['id']]);
            $db->commit();

            unset($_SESSION['jeton_reinitialisation_lien']);
            $this->app->redirect('/connexion?motdepasse=modifie');
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->app->redirect('/nouveau-mot-de-passe?erreur=serveur');
        }
    }

    private function lireJetonReinitialisation(string $jeton)
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $jeton)) {
            return false;
        }
        try {
            $statement = $this->app->db()->prepare(
                "SELECT j.id, j.id_utilisateur FROM jetons_reinitialisation j
                 JOIN utilisateurs u ON u.id = j.id_utilisateur
                 WHERE j.jeton_hash = ? AND j.expire_le > CURRENT_TIMESTAMP AND u.est_actif = 1 LIMIT 1"
            );
            $statement->execute([hash('sha256', $jeton)]);
            return $statement->fetch();
        } catch (\Throwable $exception) {
            return false;
        }
    }

}
