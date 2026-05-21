<?php
require_once("../config/database.php");

function addResult($cnx,$email,$score){
    $sql="INSERT INTO results(user_email,score)
          VALUES('$email','$score')";
    mysqli_query($cnx,$sql);
}
?>