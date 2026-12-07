<?php

namespace app\controllers;

class ControleurErreur extends ControleurBase
{
    public function accesInterdit(): void
    {
        parent::error(403);
    }
    public function pageIntrouvable(): void
    {
        parent::error(404);
    }
    public function erreurServeur(): void
    {
        parent::error(500);
    }
}
