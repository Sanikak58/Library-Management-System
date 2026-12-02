<?php
session_start();
$server = "localhost";
$username="root";
$password="";
$dbname="qrcodedb";

$conn = new mysqli($server,$username,$password,$dbname);

if($conn->connect_error){
    die("Connection failed" .$conn->connect_error);
}
 if (isset($_POST['submit']  )) {
    $id =  $_POST['id'];
     $firstname =  $_POST['firstname'];  
      $age =  $_POST['age'];
     $gender = $_POST['gender'];
     $category =  $_POST['category'];
      $department =  $_POST['department'];
    
     
     
    $sql = "INSERT INTO `student`( `STUDENTID`, `FIRSTNAME`, `AGE`, `GENDER`, `CATEGORY`, `DEPARTMENT`) VALUES ('$id','$firstname','$age','$gender','$category','$department')";

    $conn->query($sql) or die($conn-error);

echo header("Location:edit.php");

 }
?>