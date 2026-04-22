<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $patients_name = $_POST['patients_name'];
    $age = $_POST['age'];
    $gender = $_POST['gender'];
    $date = $_POST['date'];
    $address = $_POST['address'];

    $sql = "INSERT INTO patients_reccord (patients_name, age, gender, date, address)
            VALUES ('$patients_name','$age','$gender','$date', '$address')";

    $conn->query($sql);

    header("Location: index.php");
    
}
?>

<h2>Add Student</h2>

<form method="POST">

    patients_name:
    <input type="text" name="patients_name" required>
    <br><br>

    age:
    <input type="number" name="age" required>
    <br><br>

    gender:
    <input type="text" name="gender" required>
    <br><br>

    date:
    <input type="date" name="date" required>
    <br><br>

    address:
    <input type="text" name="address" required>
    <br><br>

    <button type="submit" name="submit">Save</button>

</form>
