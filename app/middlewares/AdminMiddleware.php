<?php

namespace app\middlewares;

class AdminMiddleware extends RoleMiddleware
{
    public function before(array $params): void
    {
        $this->requireRole(['ADMINISTRATEUR']);
    }
}
