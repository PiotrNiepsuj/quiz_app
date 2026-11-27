<?php
require ('../includes/connect_db.php');
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['id'];

$stmt = $connection->prepare('SELECT flashcard_deck_id, flashcard_name FROM flashcard_decks WHERE creator_id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$decks = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Twoje fiszki</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo.ico">
</head>
<body>
<header>
    <div class="left">
        <a class="logo_a" href="../index.php">
            <img class="ikonki logo" src="../assets/images/logo.png" alt="Logo">
        </a>
        <a class="none_decor" href="../index.php">
            <p class="logo_text">FiszQuiz</p>
        </a>
    </div>
    <nav class="right">
        <ul class="menu">
            <li id="account" class="ikonki">
                <img src="../assets/uploads/avatars/<?= $_SESSION['avatar_path'] ?? 'default_avatar.png' ?>" class="konto" alt="Konto">
            </li>
        </ul>
    </nav>
</header>
<main class="decks_main">
    <div class="back_container one_row">
        <div>
            <a href="../quiz_search_page/search.php?tryb=fiszki" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
        </div>
    </div>

    <section class="decks_intro">
        <h1 class="decks_title">Twoje fiszki</h1>
        <p class="decks_category">Zestawy fiszek, które stworzyłeś.</p>
    </section>

    <section class="decks_grid">
        <?php if (empty($decks)): ?>
            <div class="no-flashcards">
                <p>Nie stworzyłeś jeszcze żadnego zestawu fiszek.</p>
                <a href="../quiz_template/add_flashcards.php" class="register upload_quiz">Dodaj swój pierwszy zestaw</a>
            </div>
        <?php else: ?>
            <?php foreach ($decks as $deck): ?>
                <div class="quiz_card deck_card">
                    <h3 class="flashcard_title"><?php echo htmlspecialchars($deck['flashcard_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <div class="actions" style="display: flex; flex-direction: column; gap: 10px; width: 100%; margin-top: 20px;">
                        <a href="../quiz_template/flashcards_template.php?deck_id=<?php echo (int)$deck['flashcard_deck_id']; ?>" class="deck_button">Otwórz</a>
                        <a href="delete_flashcard_deck.php?id=<?php echo (int)$deck['flashcard_deck_id']; ?>" class="deck_button" style="background-color: #c62828;" onclick="return confirm('Czy na pewno chcesz usunąć ten zestaw fiszek?')">Usuń</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
<footer>
    <div class="footer_container">
        <p class="kontakt">Kontakt:</p>
        <p class="telefon">tel: +48 671 692 137</p>
        <p class="adres">Główna siedziba: Chorzowska 5 Gliwice</p>
        <a class="email" href="mailto:jakis.mail@gmail.com">email: jakis.mail@gmail.com</a>
        <p class="copyright">Copyright © 2025-2026 | Motorola Science Cup | Team Kursanci</p>
    </div>
</footer>
<script src="../assets/js/profile_button.js"></script>
</body>
</html>
