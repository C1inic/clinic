<?php
session_start();

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

$homeTargets = [
    __DIR__ . "/index.html" => "index.html",
    __DIR__ . "/index.php" => "index.php",
    __DIR__ . "/login.php" => "login.php",
];

$redirectTo = "index.html";
foreach ($homeTargets as $fsPath => $webPath) {
    if (is_file($fsPath)) {
        $redirectTo = $webPath;
        break;
    }
}

header("Location: " . $redirectTo);
exit();