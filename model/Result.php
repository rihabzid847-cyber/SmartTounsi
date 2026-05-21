<?php

class Result {
    public $id;
    public $user_email;
    public $score;

    public function __construct($email,$score){
        $this->user_email = $email;
        $this->score = $score;
    }
}
?>