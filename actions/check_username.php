<?php
// Author: Ignacy Aleksander Setlak

try {
    require_once "../includes/connect_db.php";

    if (!isset($connection) || !$connection) {
        header('Location: error.php');
        exit;
    }

    $username = $_POST["username"];

    $query = $connection->prepare("SELECT * FROM users WHERE username = ?");
    $query->bind_param("s", $username);
    $query->execute();
    $result = $query->get_result();

    if ($result->num_rows == 0) {
        echo "no";
    } else {
        echo "yes";
    }
} catch (Exception|mysqli_sql_exception $e) {
    header('Location: ../error.php');
}