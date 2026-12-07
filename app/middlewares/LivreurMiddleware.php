<?php
declare(strict_types=1);

namespace app\middlewares;

class LivreurMiddleware extends RoleMiddleware
{
    public function before(array $params): void
    {
        $this->requireRole(['LIVREUR']);
    }
}
