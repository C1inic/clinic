<?php
// patient/edit-user.php
session_start();

if (isset($_SESSION["user"])) {
    if (($_SESSION["user"]) == "" or $_SESSION['usertype'] != 'p') {
        header("location: ../login.php");
        exit();
    }
} else {
    header("location: ../login.php");
    exit();
}

include("../connection.php");

$error = '3';
$id = (int)($_POST['id00'] ?? 0);

if ($_POST) {
    $name = $_POST['name'];
    $usern = $_POST['usern'] ?? $_POST['docusern'] ?? '';
    $oldemail = $_POST["oldemail"];
    $address = $_POST['address'];
    $email = $_POST['email'];
    $tele = $_POST['Tele'];
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];

    if ($password == $cpassword) {
        $error = '3';

        $sqlmain = "select pid from patient where pemail=?;";
        $stmt = $database->prepare($sqlmain);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $id2 = (int)$result->fetch_assoc()["pid"];
        } else {
            $id2 = $id;
        }

        if ($id2 != $id) {
            $error = '1';
        } else {
            $upd1 = $database->prepare("update patient set pemail=?, pname=?, ppassword=?, pusern=?, ptel=?, paddress=? where pid=?");
            $upd1->bind_param("ssssssi", $email, $name, $password, $usern, $tele, $address, $id);
            $upd1->execute();

            $upd2 = $database->prepare("update webuser set username=? where username=?");
            $upd2->bind_param("ss", $usern, $usern);
            $upd2->execute();

            $_SESSION['user'] = $usern;
            $error = '4';
        }
    } else {
        $error = '2';
    }
}

header("location: settings.php?action=edit&error=" . $error . "&id=" . $id);
exit();
?>