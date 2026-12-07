<?php

namespace app\controllers;

class ControleurAuthentification extends ControleurBase
{
	public function accueil(): void { parent::home(); }
	public function inscription(): void { parent::auth('register'); }
	public function connexion(): void { parent::auth('login'); }
	public function composants(): void { parent::components(); }
}
