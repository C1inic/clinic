<?php
$servername = "localhost";
$username = "root";  
$password = ""; 
$dbname = "3m44s"; 

$database = new mysqli($servername, $username, $password, $dbname);

if ($database->connect_error) {
    die("Mali mo Tatay " . $database->connect_error);
}
?>

