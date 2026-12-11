<?php
// patient/delete-appointment.php
session_start();

if (isset($_SESSION["user"])) {
    if (($_SESSION["user"]) == "" or ($_SESSION['usertype'] != 'p' && $_SESSION['usertype'] != 'a')) {
        header("location: ../login.php");
        exit();
    }
} else {
    header("location: ../login.php");
    exit();
}

if ($_GET && isset($_GET["id"])) {
    include("../connection.php");
    $id = (int)$_GET["id"];
    $stmt = $database->prepare("delete from appointment where appoid=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("location: appointment.php");
    exit();
}
?>