<?php
declare(strict_types=1);

namespace app\middlewares;

class LivreurMiddleware extends RoleMiddleware
{
    public function before(array $params): void
    {
        $this->requireRole(['LIVREUR']);

        // Une session ouverte ne doit pas contourner la désactivation du compte.
        $statement = $this->app
            ->db()
            ->prepare(
                "SELECT id FROM utilisateurs WHERE id = ? AND role = 'LIVREUR' AND est_actif = 1",
            );
        $statement->execute([(int) ($_SESSION['utilisateur']['id'] ?? 0)]);
        if ($statement->fetch() === false) {
            unset($_SESSION['utilisateur']);
            $this->app->redirect('/erreurs/403', 403);
            exit();
        }
    }
}
