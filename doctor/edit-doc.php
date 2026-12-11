<?php
session_start();

if (!isset($_SESSION["user"]) || $_SESSION["user"] === "" || ($_SESSION["usertype"] ?? "") !== 'd') {
    header("location: ../login.php");
    exit();
}

include("../connection.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: settings.php");
    exit();
}

$sessionUsern = $_SESSION["user"];
$docStmt = $database->prepare("SELECT docid, docemail, docusern FROM doctor WHERE docusern = ? LIMIT 1");
$docStmt->bind_param("s", $sessionUsern);
$docStmt->execute();
$currentDoc = $docStmt->get_result()->fetch_assoc();
$docStmt->close();

if (!$currentDoc) {
    session_destroy();
    header("location: ../login.php");
    exit();
}

$id = isset($_POST['id00']) ? (int)$_POST['id00'] : 0;
if ($id <= 0 || $id !== (int)$currentDoc["docid"]) {
    header("location: settings.php?action=edit&error=3&id=" . (int)$currentDoc["docid"]);
    exit();
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$usern = trim($_POST['usern'] ?? '');
$tele = trim($_POST['Tele'] ?? '');
$spec = isset($_POST['spec']) ? (int)$_POST['spec'] : 0;
$password = $_POST['password'] ?? '';
$cpassword = $_POST['cpassword'] ?? '';
$oldUsern = $currentDoc["docusern"];

if ($name === '' || $email === '' || $usern === '' || $tele === '' || $spec <= 0 || $password === '') {
    header("location: settings.php?action=edit&error=3&id=" . $id);
    exit();
}

if ($password !== $cpassword) {
    header("location: settings.php?action=edit&error=2&id=" . $id);
    exit();
}

$dupStmt = $database->prepare(
    "SELECT docid FROM doctor WHERE (docemail = ? OR docusern = ?) AND docid != ? LIMIT 1"
);
$dupStmt->bind_param("ssi", $email, $usern, $id);
$dupStmt->execute();
$dupRow = $dupStmt->get_result()->fetch_assoc();
$dupStmt->close();

if ($dupRow) {
    header("location: settings.php?action=edit&error=1&id=" . $id);
    exit();
}

$database->begin_transaction();

try {
    $updDoc = $database->prepare(
        "UPDATE doctor SET docemail = ?, docname = ?, docpassword = ?, docusern = ?, doctel = ?, specialties = ? WHERE docid = ?"
    );
    $updDoc->bind_param("sssssii", $email, $name, $password, $usern, $tele, $spec, $id);
    if (!$updDoc->execute()) {
        throw new Exception("Failed to update doctor profile.");
    }
    $updDoc->close();

    $updWeb = $database->prepare(
        "UPDATE webuser SET username = ? WHERE username = ? AND usertype = 'd'"
    );
    $updWeb->bind_param("ss", $usern, $oldUsern);
    if (!$updWeb->execute()) {
        throw new Exception("Failed to update webuser account.");
    }
    $updWeb->close();

    $database->commit();
    $_SESSION["user"] = $usern;
    header("location: settings.php?action=edit&error=4&id=" . $id);
    exit();
} catch (Throwable $e) {
    $database->rollback();
    header("location: settings.php?action=edit&error=3&id=" . $id);
    exit();
}