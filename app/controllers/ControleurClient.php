<?php

namespace app\controllers;

class ControleurClient extends ControleurBase
{
	public function tableauDeBord(): void { parent::dashboard('client'); }
	public function profil(): void { parent::profile(); }
	public function modifierProfil(): void { parent::profile(); }
	public function modifierMotDePasse(): void { parent::profile(); }
}
