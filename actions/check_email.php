<?php
// Author: Ignacy Aleksander Setlak

try {
    require_once __DIR__ . '/../includes/connect_db.php';

    if (!isset($connection) || !$connection) {
        throw new Exception("Błąd połączenia z bazą danych!");
    }

    if (!isset($_POST['email']))
        throw new Exception('Nie podano adresu e-mail');
    $email = $_POST["email"];

    $query = $connection->prepare("SELECT user_id FROM users WHERE email = ?");
    $query->bind_param("s", $email);
    $query->execute();
    $result = $query->get_result();

    if ($result->num_rows == 0) {
        echo "no";
    } else {
        echo "yes";
    }
} catch (Exception|mysqli_sql_exception $e) {
    echo 'Error: ' . $e->getMessage();
}