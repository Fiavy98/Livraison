<?php
declare(strict_types=1);

namespace app\middlewares;

class ClientMiddleware extends RoleMiddleware
{
    public function before(array $params): void
    {
        $this->requireRole(['CLIENT']);
    }
}
