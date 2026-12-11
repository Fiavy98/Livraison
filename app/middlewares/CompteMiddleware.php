<?php

namespace app\middlewares;

class CompteMiddleware extends RoleMiddleware
{
    public function before(array $params): void
    {
        $this->requireRole(['CLIENT', 'GESTIONNAIRE', 'LIVREUR', 'ADMINISTRATEUR']);
    }
}
