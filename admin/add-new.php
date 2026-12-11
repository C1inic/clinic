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

$name = trim($_POST['name'] ?? '');
$usern = trim($_POST['usern'] ?? ($_POST['nic'] ?? ''));
$spec = isset($_POST['spec']) ? (int)$_POST['spec'] : 0;
$email = trim($_POST['email'] ?? '');
$tele = trim($_POST['Tele'] ?? '');
$password = $_POST['password'] ?? '';
$cpassword = $_POST['cpassword'] ?? '';

if ($name === '' || $usern === '' || $spec <= 0 || $email === '' || $tele === '' || $password === '') {
    header("location: doctors.php?action=add&error=3");
    exit();
}

if ($password !== $cpassword) {
    header("location: doctors.php?action=add&error=2");
    exit();
}

$checkStmt = $database->prepare(
    "SELECT 1 FROM webuser WHERE username = ? UNION SELECT 1 FROM doctor WHERE docemail = ? OR docusern = ? LIMIT 1"
);
$checkStmt->bind_param("sss", $usern, $email, $usern);
$checkStmt->execute();
$exists = $checkStmt->get_result()->num_rows > 0;
$checkStmt->close();

if ($exists) {
    header("location: doctors.php?action=add&error=1");
    exit();
}

$database->begin_transaction();

try {
    $insDoc = $database->prepare(
        "INSERT INTO doctor (docemail, docname, docpassword, docusern, doctel, specialties) VALUES (?, ?, ?, ?, ?, ?)"
    );
    $insDoc->bind_param("sssssi", $email, $name, $password, $usern, $tele, $spec);
    if (!$insDoc->execute()) {
        throw new Exception("Doctor insert failed.");
    }
    $insDoc->close();

    $insWeb = $database->prepare("INSERT INTO webuser (username, usertype) VALUES (?, 'd')");
    $insWeb->bind_param("s", $usern);
    if (!$insWeb->execute()) {
        throw new Exception("Webuser insert failed.");
    }
    $insWeb->close();

    $database->commit();
    header("location: doctors.php?action=add&error=4");
    exit();
} catch (Throwable $e) {
    $database->rollback();
    header("location: doctors.php?action=add&error=3");
    exit();
}