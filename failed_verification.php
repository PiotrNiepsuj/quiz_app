<?php
// Author: Ignacy Aleksander Setlak

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        require_once "includes/connect_db.php";

        if (!isset($_SESSION["csrf_token"]) || $_SESSION["csrf_token"] !== $_POST["csrf_token"])
            throw new Exception();

        $password = trim($_POST['password']);
        $usernameOrEmail = trim($_POST['username_or_email']);

        if (!isset($connection) || !$connection || $usernameOrEmail == "" || $password == "")
            throw new Exception();


        $whatIsIt = UsernameOrEmail($usernameOrEmail);

        $result = searchForUsersData($connection, $usernameOrEmail, $whatIsIt);

        $message = TryTologIn($connection, $result, $password);

        $connection->close();
    }
} catch (Exception|mysqli_sql_exception $e) {
    header('Location: error.php');
    exit;
}

function UsernameOrEmail($usernameOrEmail): string
{
    if (filter_var($usernameOrEmail, FILTER_VALIDATE_EMAIL))
        return 'email';

    return 'username';
}

function searchForUsersData($connection, $usernameOrEmail, $whatIsIt)
{
    if ($whatIsIt !== 'username' && $whatIsIt !== 'email')
        throw new Exception();

    $query = $connection->prepare("
        SELECT password_hash, user_id, username, verification_token_used_at 
        FROM users 
        WHERE $whatIsIt = ?");
    $query->bind_param("s", $usernameOrEmail);
    $query->execute();

    $result = $query->get_result();
    $query->close();

    return $result;
}

function TryTologIn($connection, $result, $password): string
{
    if ($result->num_rows == 0) {
        return "Niepoprawna nazwa użytkownika lub hasło.";
    }

    $row = $result->fetch_assoc();

    if ($row["verification_token_used_at"] == NULL) {
        return "Twoje konto nie zostało jeszcze aktywowane.";
    }

    $hash = $row['password_hash'];

    if (password_verify($password, $hash)) {
        logIn($connection, $row['user_id'], $row['username']);
    } else {
        return "Niepoprawna nazwa użytkownika/e-mail lub hasło.";
    }
}

function logIn($connection, $userId, $username): void
{
    session_regenerate_id();
    $_SESSION['id'] = (int)$userId;
    $_SESSION['username'] = $username;

    $connection->close();

    header('Location: index.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Zaloguj się</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="author" content="Ignacy Aleksander Setlak, Yurii Ukhman">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="assets/images/logo.ico">
</head>
<body>
    <header>
        <div class="left">
            <a class="logo_a" href="index.php"><img class="ikonki logo" src="assets/images/logo.png" alt="Logo"></a>
            <a class="none_decor" href="index.php"><p class="logo_text">FiszQuiz</p></a>
        </div>
        <nav class="right">
            <ul class="menu">
            <li id="account" class="ikonki"><img src="assets/uploads/avatars/<?= $_SESSION['avatar_path'] ?? 'default_avatar.png' ?>" class="konto" alt="Konto"></li>
            </ul>
        </nav>
    </header>
    <main>
        <div class="container_flex login_blue_flex">
        <div class="container_blue login_blue">
            <h2 class="title_reset">Weryfikacja nieudana</h2>
            <p class="p_text_email">Link może być niepoprawny lub przedawniony, lub twoje konto już zostało zweryfikowane.</p>
        </div>
        </div>
    </main>

    <footer>
        <div class="footer_container">
        <p class="kontakt">Kontakt:</p>
        <p class="telefon">tel: +48  671 692 137</p>
        <p class="adres">Główna siedziba: Chorzowska 5 Gliwice </p>
        <a class="email" href="mailto:jakis.mail@gmail.com">email: jakis.mail@gmail.com</a>               
        <p class="copyright">Copyright © 2025-2026 | Motorola Science Cup | Team Kursanci</p>
        </div>  
    </footer>
    <script src="assets/js/profile_button.js"></script>
</body>
</html>
