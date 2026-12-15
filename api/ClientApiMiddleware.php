<?php

namespace app\api;

use app\middlewares\ClientMiddleware;

class ClientApiMiddleware extends ClientMiddleware
{
    protected function refuserAcces(bool $connecte): void
    {
        $code = $connecte ? 403 : 401;
        $message = $connecte ? 'Acc?s interdit' : 'Authentification requise';
        $this->app->jsonHalt(['erreur' => $message], $code);
    }
}
