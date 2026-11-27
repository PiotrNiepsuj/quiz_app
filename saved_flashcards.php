<?php
session_start();

include "includes/connect_db.php";

if (!$connection) {
    die("Connection failed: " . mysqli_connect_error());
}

if (!isset($_SESSION["id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["id"];

$query = "SELECT 
            fd.flashcard_deck_id, 
            fd.flashcard_name, 
            users.username AS creator_username
          FROM flashcard_decks_saved fds
          INNER JOIN flashcard_decks fd 
            ON fds.flashcard_deck_id = fd.flashcard_deck_id
          INNER JOIN users 
            ON fd.creator_id = users.user_id
          WHERE fds.user_id = $user_id";

$result = mysqli_query($connection, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($connection));
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zapisane fiszki - FiszQuiz</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="assets/images/logo.ico">
</head>
<body class="search_page">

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

<main class="decks_main">
    <div class="back_container one_row">
        
        <div>
            <a href="quiz_search_page/search.php?tryb=fiszki" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
        </div>
    </div>
    <section class="decks_intro">
        <h1 class="decks_title">Moje zapisane fiszki</h1>
        <p class="decks_category">Talie, które zapisałeś, aby mieć do nich szybki dostęp.</p>
    </section>

    <section class="decks_grid">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <div class="karta deck_card" id="deck-card-<?php echo htmlspecialchars($row['flashcard_deck_id'], ENT_QUOTES, 'UTF-8'); ?>">
                    <p class="karta-etykieta deck_name"><?php echo htmlspecialchars($row['flashcard_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="quiz_creator">
                        <?php echo 'Autor: ' . htmlspecialchars($row["creator_username"], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <a href="quiz_template/flashcards_template.php?deck_id=<?php echo htmlspecialchars($row['flashcard_deck_id'], ENT_QUOTES, 'UTF-8'); ?>" class="deck_button">Otwórz talie</a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-flashcards">
                <p>Nie masz jeszcze żadnych zapisanych fiszek.</p>
                <a href="search.php" class="back-link">Przeglądaj kategorie</a>
            </div>
        <?php endif; ?>
    </section>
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