<?php
session_start();

if (!isset($_SESSION["user"]) || $_SESSION["user"] === "" || ($_SESSION["usertype"] ?? "") !== 'd') {
    header("location: ../login.php");
    exit();
}

include("../connection.php");

$usern = $_SESSION["user"];
$docStmt = $database->prepare("SELECT docid FROM doctor WHERE docusern = ? LIMIT 1");
$docStmt->bind_param("s", $usern);
$docStmt->execute();
$docRow = $docStmt->get_result()->fetch_assoc();
$docStmt->close();

if (!$docRow) {
    session_destroy();
    header("location: ../login.php");
    exit();
}

$docid = (int)$docRow["docid"];
$appoid = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($appoid > 0) {
    $delStmt = $database->prepare(
        "DELETE appointment FROM appointment
         INNER JOIN schedule ON appointment.scheduleid = schedule.scheduleid
         WHERE appointment.appoid = ? AND schedule.docid = ?"
    );
    $delStmt->bind_param("ii", $appoid, $docid);
    $delStmt->execute();
    $delStmt->close();
}

header("location: appointment.php");
exit();