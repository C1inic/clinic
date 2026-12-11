<?php
session_start();

if (!isset($_SESSION["user"]) || $_SESSION["user"] === "" || ($_SESSION["usertype"] ?? "") !== 'p') {
    header("location: ../login.php");
    exit();
}

$sessionUser = $_SESSION["user"];

include("../connection.php");

$userStmt = $database->prepare("SELECT pid, pusern, pemail FROM patient WHERE pusern = ? OR pemail = ? LIMIT 1");
$userStmt->bind_param("ss", $sessionUser, $sessionUser);
$userStmt->execute();
$userfetch = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$userfetch) {
    session_destroy();
    header("location: ../login.php");
    exit();
}

$loggedInPid = (int)$userfetch["pid"];

if (isset($_GET["id"])) {
    $targetId = (int)$_GET["id"];

    if ($targetId > 0 && $targetId === $loggedInPid) {
        $stmt = $database->prepare("SELECT pid, pusern, pemail FROM patient WHERE pid = ? LIMIT 1");
        $stmt->bind_param("i", $targetId);
        $stmt->execute();
        $patientRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($patientRow) {
            $targetUsername = (string)$patientRow["pusern"];

            $delAppt = $database->prepare("DELETE FROM appointment WHERE pid = ?");
            $delAppt->bind_param("i", $targetId);
            $delAppt->execute();
            $delAppt->close();

            $delWebuser = $database->prepare("DELETE FROM webuser WHERE username = ? AND usertype = 'p'");
            $delWebuser->bind_param("s", $targetUsername);
            $delWebuser->execute();
            $delWebuser->close();

            $delPatient = $database->prepare("DELETE FROM patient WHERE pid = ?");
            $delPatient->bind_param("i", $targetId);
            $delPatient->execute();
            $delPatient->close();
        }
    }

    header("location: ../logout.php");
    exit();
}

header("location: settings.php");
exit();