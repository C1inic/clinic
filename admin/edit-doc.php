<?php
session_start();

$searchRoots = [
    __DIR__ . "/../../connection.php",
    __DIR__ . "/../connection.php",
    __DIR__ . "/connection.php",
];
$loadedConn = null;
foreach ($searchRoots as $candidate) {
    if (is_file($candidate)) {
        include_once($candidate);
        $loadedConn = $candidate;
        break;
    }
}
if (!$loadedConn || !isset($database) || !($database instanceof mysqli)) {
    die("Database connection file not found.");
}

if (!isset($_SESSION["user"]) || $_SESSION["user"] === "" || ($_SESSION["usertype"] ?? "") !== 'a') {
    $loginTarget = is_file(__DIR__ . "/../../login.php") ? "../../login.php" : "../login.php";
    header("location: " . $loginTarget);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: doctors.php");
    exit();
}

$id = isset($_POST['id00']) ? (int)$_POST['id00'] : 0;
$name = trim($_POST['name'] ?? '');
$usern = trim($_POST['usern'] ?? '');
$spec = isset($_POST['spec']) ? (int)$_POST['spec'] : 0;
$email = trim($_POST['email'] ?? '');
$tele = trim($_POST['Tele'] ?? '');
$password = $_POST['password'] ?? '';
$cpassword = $_POST['cpassword'] ?? '';

if ($id <= 0 || $name === '' || $usern === '' || $spec <= 0 || $email === '' || $tele === '') {
    header("location: doctors.php?action=edit&error=3&id=" . $id);
    exit();
}

if ($password !== $cpassword) {
    header("location: doctors.php?action=edit&error=2&id=" . $id);
    exit();
}

$curStmt = $database->prepare("SELECT docemail, docpassword, docusern FROM doctor WHERE docid = ? LIMIT 1");
$curStmt->bind_param("i", $id);
$curStmt->execute();
$curDoc = $curStmt->get_result()->fetch_assoc();
$curStmt->close();

if (!$curDoc) {
    header("location: doctors.php?action=edit&error=3&id=" . $id);
    exit();
}

$oldUsern = $curDoc["docusern"] ?? "";
$finalPassword = ($password !== '') ? $password : ($curDoc["docpassword"] ?? "");

$dupStmt = $database->prepare(
    "SELECT docid FROM doctor WHERE (docemail = ? OR docusern = ?) AND docid != ? LIMIT 1"
);
$dupStmt->bind_param("ssi", $email, $usern, $id);
$dupStmt->execute();
$dupRow = $dupStmt->get_result()->fetch_assoc();
$dupStmt->close();

if ($dupRow) {
    header("location: doctors.php?action=edit&error=1&id=" . $id);
    exit();
}

$database->begin_transaction();

try {
    $updDoc = $database->prepare(
        "UPDATE doctor SET docemail = ?, docname = ?, docpassword = ?, docusern = ?, doctel = ?, specialties = ? WHERE docid = ?"
    );
    $updDoc->bind_param("sssssii", $email, $name, $finalPassword, $usern, $tele, $spec, $id);
    if (!$updDoc->execute()) {
        throw new Exception("Failed to update doctor.");
    }
    $updDoc->close();

    if ($oldUsern !== "") {
        $updWeb = $database->prepare("UPDATE webuser SET username = ? WHERE username = ? AND usertype = 'd'");
        $updWeb->bind_param("ss", $usern, $oldUsern);
        if (!$updWeb->execute()) {
            throw new Exception("Failed to update webuser.");
        }
        $updWeb->close();
    }

    $database->commit();
    header("location: doctors.php?action=edit&error=4&id=" . $id);
    exit();
} catch (Throwable $e) {
    $database->rollback();
    header("location: doctors.php?action=edit&error=3&id=" . $id);
    exit();
}