<?php
declare(strict_types=1);

namespace app\middlewares;

class GestionMiddleware extends RoleMiddleware
{
    public function before(array $params): void
    {
        $this->requireRole(['GESTIONNAIRE', 'ADMINISTRATEUR']);
    }
}
