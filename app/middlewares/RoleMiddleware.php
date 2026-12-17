<?php
declare(strict_types=1);

namespace app\middlewares;

use flight\Engine;

abstract class RoleMiddleware
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    protected function requireRole(array $roles): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $utilisateur = $_SESSION['utilisateur'] ?? null;
        if (is_array($utilisateur) && !empty($utilisateur['id'])) {
            $statement = $this->app
                ->db()
                ->prepare(
                    'SELECT id, nom, courriel, telephone, role, est_actif FROM utilisateurs WHERE id = ?',
                );
            $statement->execute([(int) $utilisateur['id']]);
            $utilisateur = $statement->fetch(\PDO::FETCH_ASSOC);
            if ($utilisateur && (int) $utilisateur['est_actif'] === 1) {
                $_SESSION['utilisateur'] = $utilisateur;
            } else {
                unset($_SESSION['utilisateur']);
                $utilisateur = null;
            }
        }
        $role = is_array($utilisateur) ? strtoupper((string) ($utilisateur['role'] ?? '')) : '';

        if ($role === '' || !in_array($role, $roles, true)) {
            $this->refuserAcces($role !== '');
        }
    }
    protected function refuserAcces(bool $connecte): void
    {
        $this->app->redirect('/erreurs/403', 403);
        exit();
    }
}
