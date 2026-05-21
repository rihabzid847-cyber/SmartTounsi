<?php
class Cours {
    public $id;
    public $id_enseignant;
    public $id_matiere;
    public $titre;
    public $niveau;
    public $chapitres;
    public $fichier_pdf;
    public $fichier_video;
    public $nom_matiere;
    public $date_creation;

    public function __construct($id_enseignant, $id_matiere, $titre, $niveau, $chapitres) {
        $this->id_enseignant = $id_enseignant;
        $this->id_matiere    = $id_matiere;
        $this->titre         = $titre;
        $this->niveau        = $niveau;
        $this->chapitres     = $chapitres;
    }
}
?>