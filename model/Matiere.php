<?php

class Matiere {

    public $id;
    public $nom;
    public $image;

    public function __construct($data){
        $this->id = $data['id'];
        $this->nom = $data['nom'];
        $this->image = $data['image'];
    }
}
