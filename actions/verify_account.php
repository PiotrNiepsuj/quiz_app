<?php
// Author: Ignacy Aleksander Setlak

try {
    require_once "../includes/connect_db.php";

    if (!isset($connection) || !$connection)
        throw new Exception('No connection with the database!');

    if (empty($_GET['token']))
        throw new Exception('No token!');

    $token = $_GET['token'];

    updateVerification($connection, $token);

    $connection->close();
} catch (Exception|mysqli_sql_exception $e) {
    header('Location: ../error.php');
}

function updateVerification($connection, $token): void
{
    $tokenHash = hash('sha256', $token);

    $query = $connection->prepare("
            UPDATE users SET
                 verification_token_used_at = UTC_TIMESTAMP()
                         WHERE verification_token = ? AND
                               verification_token_expires_at > UTC_TIMESTAMP() AND
                               verification_token_used_at IS NULL");

    $query->bind_param("s", $tokenHash);
    $query->execute();

    if ($query->affected_rows === 0) {
        $query->close();
        header('Location: ../failed_verification.php');
        exit;
    }

    $query->close();
}

?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="referrer" content="no-referrer">
    <title>Weryfikacja konta</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
            <a class="logo_a" href="../index.php"><img class="ikonki logo" src="../assets/images/logo.png" alt="Logo"></a>
            <a class="none_decor" href="../index.php"><p class="logo_text">FiszQuiz</p></a>
        </div>
        <nav class="right">
            <ul class="menu">
                <li id="account" class="ikonki"><img src="../assets/uploads/avatars/<?= $_SESSION['avatar_path'] ?? 'default_avatar.png' ?>" class="konto" alt="Konto"></li>
            </ul>
        </nav>
    </header>
    <main>
        <div class="container_flex login_blue_flex">
        <div class="container_blue login_blue">
            <h2 class="title_reset">Twoje konto zostało zweryfikowane pomyślnie.</h2>
            <p class="p_text_email">Możesz zamknąć tę stronę i zacząć używać aplikacji.</p>
            <?php require __DIR__ . '/../includes/get_base_url.php'; ?>
            <a class="log_in" href="<?= getBaseUrl() . '/login.php' ?>">Zaloguj się</a>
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
    <script src="../assets/js/profile_button.js"></script>
</body>
</html>
