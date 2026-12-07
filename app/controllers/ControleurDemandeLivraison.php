<?php

namespace app\controllers;

class ControleurDemandeLivraison extends ControleurBase
{
	public function nouvelleDemande(): void { parent::newDelivery(); }
	public function listeDemandesClient(): void { parent::deliveries('client'); }
	public function detailDemandeClient($id): void { parent::detail('client', $id); }
	public function annulerDemande($id): void { parent::detail('client', $id); }
}
