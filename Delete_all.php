<?php
include 'db.php';

$conn->query("DELETE FROM patients_record");

header("Location: index.php");

?>