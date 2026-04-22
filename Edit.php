<?php
include 'db.php';

$id = $_GET['id'];

$result = $conn->query("SELECT * FROM patients_record WHERE id=$id");
$row = $result->fetch_assoc();

if(isset($_POST['update'])){

$patients_name = $_POST['patients_name'];
$age = $_POST['age'];
$gender = $_POST['gender'];
$date = $_POST['date'];
$time = $_POST['time'];

$sql = "UPDATE patients_record
        SET patients_name='$patients_name', age='$age', gender='$gender', date='$date', time='$time'
        WHERE id=$id";

$conn->query($sql);

header("Location: index.php");
}
?>

<h1>Edit patients_record</h1>

<form method="POST">

    patients_name:
    <input type="text" patients_name="patients_name" value="<?php echo $row['patients_name']; ?>">
    <br><br>

    age:
    <input type="age" name="age" value="<?php echo $row['age']; ?>">
    <br><br>

    gender:
    <input type="text" name="gender" value="<?php echo $row['gender']; ?>">
    <br><br>

      gender:
    <input type="text" name="date" value="<?php echo $row['date']; ?>">
    <br><br>

      gender:
    <input type="text" name="time" value="<?php echo $row['time']; ?>">
    <br><br>

    <button type="submit" name="update">Update</button>

</form>
    
