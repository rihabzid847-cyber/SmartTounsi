<?php
class User {
    public $id;
    public $nom;
    public $prenom;
    public $email;
    public $role;
    public $xp;
    public $niveau;
    public $class_id;
    public $matiere_id;
    public $placement_done;
    public $avatar;

    public function __construct($data) {
        $this->id             = $data['id'];
        $this->nom            = $data['nom'];
        $this->prenom         = $data['prenom'] ?? '';
        $this->email          = $data['email'];
        $this->role           = $data['role'] ?? 'eleve';
        $this->xp             = $data['xp'] ?? 0;
        $this->niveau         = $data['niveau'] ?? 'debutant';
        $this->class_id       = $data['class_id'] ?? null;
        $this->matiere_id     = $data['matiere_id'] ?? null;
        $this->placement_done = $data['placement_done'] ?? 0;
        $this->avatar         = $data['avatar'] ?? null;
    }
}
?>