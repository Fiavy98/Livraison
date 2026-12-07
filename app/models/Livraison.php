<?php

namespace app\models;

use Flight;

class Livraison {
    private $db;

    public function __construct($db) {
		$this->db = $db;
	}

    public function AllLivraison(){
        $stmt = $this->db->query("SELECT * FROM demandes_livraison");
        return $stmt->fetchAll();
    }

}

?>
