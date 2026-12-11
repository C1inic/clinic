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
$scheduleid = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($scheduleid > 0) {
    $delStmt = $database->prepare("DELETE FROM schedule WHERE scheduleid = ? AND docid = ?");
    $delStmt->bind_param("ii", $scheduleid, $docid);
    $delStmt->execute();
    $delStmt->close();
}

header("location: schedule.php");
exit();