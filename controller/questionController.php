<?php
require_once(__DIR__ . "/../config/database.php");

function getQuestions($cnx){
    $sql = "SELECT * FROM questions";
    $res = mysqli_query($cnx, $sql);
    $questions = [];
    while($row = mysqli_fetch_object($res)){
        $questions[] = $row;
    }
    return $questions;
}
?>