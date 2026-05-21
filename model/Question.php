<?php
class Question {
    public $id;
    public $question;
    public $opt1;
    public $opt2;
    public $opt3;
    public $correct;

    public function __construct($data) {
        $this->id = $data['id'];
        $this->question = $data['question'];
        $this->opt1 = $data['opt1'];
        $this->opt2 = $data['opt2'];
        $this->opt3 = $data['opt3'];
        $this->correct = $data['correct'];
    }
}