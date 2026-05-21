<?php
class Message {
    public $id;
    public $expediteur;
    public $destinataire;
    public $message; 
    public $reponse;
    public $created_at;
    public $lu;

    public function __construct($exp, $dest, $msg) {
        $this->expediteur = $exp;
        $this->destinataire = $dest;
        $this->message = $msg;
    }
}
?>