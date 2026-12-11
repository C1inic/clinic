<?php

    session_start();

    if(isset($_SESSION["user"])){
        if(($_SESSION["user"])=="" or $_SESSION['usertype']!='a'){
            header("location: ../login.php");
        }

    }else{
        header("location: ../login.php");
    }
    
    
    if($_GET){
        //import database
        include("../connection.php");
        $id=$_GET["id"];
        $result001= $database->query("select * from doctor where docid=$id;");
        $usern=($result001->fetch_assoc())["docusern"];
        $sql= $database->query("delete from webuser where username='$usern';");
        $sql= $database->query("delete from doctor where docusern='$usern';");
        //print_r($email);
        header("location: doctors.php");
    }


?>