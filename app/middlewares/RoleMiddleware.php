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
        $role = is_array($utilisateur)
            ? strtoupper((string) ($utilisateur['role'] ?? ''))
            : '';

        if ($role === '' || !in_array($role, $roles, true)) {
            $this->app->redirect('/erreurs/403', 403);
            exit;
        }
    }
}
