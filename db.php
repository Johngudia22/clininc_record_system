<?php

$host = "localhost";
$username ="root";
$password ="";
$database ="clinic_record_system";

$conn = mysqli_connect($host, $username, $password, $database);

if(!$conn){
    die("Connection Failde: ".mysqli_connect_error());
}
echo "Connecteed Successfully:"
?>