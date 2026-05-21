<?php
class Exercice {

    private $id;
    private $id_enseignant;
    private $id_matiere;
    private $titre;
    private $niveau;
    private $difficulte;
    private $fichier_pdf;
    private $nom_matiere;
    private $date_creation;

    public function __construct($id_enseignant, $id_matiere, $titre, $niveau, $difficulte, $fichier_pdf = null) {
        $this->id_enseignant = $id_enseignant;
        $this->id_matiere    = $id_matiere;
        $this->titre         = $titre;
        $this->niveau        = $niveau;
        $this->difficulte    = $difficulte;
        $this->fichier_pdf   = $fichier_pdf;
        $this->date_creation = date("Y-m-d H:i:s");
    }

    public function getId() { return $this->id; }
    public function getIdEnseignant() { return $this->id_enseignant; }
    public function getIdMatiere() { return $this->id_matiere; }
    public function getTitre() { return $this->titre; }
    public function getNiveau() { return $this->niveau; }
    public function getDifficulte() { return $this->difficulte; }
    public function getFichierPdf() { return $this->fichier_pdf; }
    public function getNomMatiere() { return $this->nom_matiere; }
    public function getDateCreation() { return $this->date_creation; }

    public function setTitre($titre) { $this->titre = $titre; }
    public function setNiveau($niveau) { $this->niveau = $niveau; }
    public function setDifficulte($difficulte) { $this->difficulte = $difficulte; }
    public function setFichierPdf($pdf) { $this->fichier_pdf = $pdf; }
    public function setNomMatiere($nom) { $this->nom_matiere = $nom; }

}
?>