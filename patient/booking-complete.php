<?php
// patient/booking-complete.php
session_start();

if (isset($_SESSION["user"])) {
    if (($_SESSION["user"]) == "" or $_SESSION['usertype'] != 'p') {
        header("location: ../login.php");
        exit();
    } else {
        $usern = $_SESSION["user"];
    }
} else {
    header("location: ../login.php");
    exit();
}

include("../connection.php");
$sqlmain = "select * from patient where pusern=?";
$stmt = $database->prepare($sqlmain);
$stmt->bind_param("s", $usern);
$stmt->execute();
$userrow = $stmt->get_result();
$userfetch = $userrow->fetch_assoc();
$userid = $userfetch["pid"];

if ($_POST && isset($_POST["booknow"])) {
    $apponum = (int)$_POST["apponum"];
    $scheduleid = (int)$_POST["scheduleid"];
    $date = $_POST["date"];

    $ins = $database->prepare("insert into appointment(pid,apponum,scheduleid,appodate) values (?,?,?,?)");
    $ins->bind_param("iiis", $userid, $apponum, $scheduleid, $date);
    $ins->execute();

    header("location: appointment.php?action=booking-added&id=" . $apponum . "&titleget=none");
    exit();
}
?>