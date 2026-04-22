<?php
include 'db.php';

$id = $_GET['id'];

$conn->query("DELETE FROM patients_record WHERE id=$id");

header("Location: index.php");

?>