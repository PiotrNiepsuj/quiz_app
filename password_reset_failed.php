<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zmiana hasła nieudana</title>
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
        <div class="container_flex">
        <div class="container_blue">
        <h2 class="title_reset">Zmiana hasła nieudana</h2>
        <p class="p_reset">Link może być niepoprawny lub przedawniony, lub twoje hasło już zostało zmienione.</p>
        <?php require __DIR__ . '/includes/get_base_url.php'; ?>
        <a class="log-in-link" href="<?= getBaseUrl() . '/forgot_password.php' ?>">Wróć do zmiany hasła</a>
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
    <!-- <a href="quiz_template/template.html">test site</a> -->
</body>
</html>
