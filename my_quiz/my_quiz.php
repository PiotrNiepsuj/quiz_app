<?php
require ('../includes/connect_db.php');
session_start();

if(!isset($_SESSION['id'])){
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['id'];

$stmt = $connection->prepare('SELECT user_role_id FROM users WHERE user_id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt = $connection->prepare('SELECT quiz_id, quiz_name, quiz_description FROM quizzes WHERE creator_id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$quizzes = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Twoje quizy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
                <a href="../quiz_search_page/search.php?tryb=quiz" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>            </div>
        </div>

    <section class="decks_intro">
        <h1 class="decks_title">Twoje quizy</h1>
        <p class="decks_category">Quizy, które stworzyłeś.</p>
    </section>

    <section class="decks_grid">
        <?php if (empty($quizzes)): ?>
            <div class="no-flashcards">
                <p>Nie stworzyłeś jeszcze żadnego quizu.</p>
                <a href="../add_quiz/add_quiz.php" class="register upload_quiz">Dodaj swój pierwszy quiz</a>
            </div>
        <?php else: ?>
            <?php foreach ($quizzes as $quiz): ?>
                <div class="quiz_card deck_card">   <!-- karta -->
                    <h3 class="quiz_name"><?php echo htmlspecialchars($quiz['quiz_name']); ?></h3>
                    <p class="quiz_desc">
                        <?php 
                            if (!empty($quiz['quiz_description'])) {
                                echo htmlspecialchars($quiz['quiz_description']);
                            } else {
                                echo '<span class="no-description">Brak opisu quizu.</span>';
                            }
                        ?>
                    </p>
                    <div class="actions" style="display: flex; flex-direction: column; gap: 10px; width: 100%;">
                        <a href="../prawdziwe_quiz_template/settings.php?quiz_id=<?php echo $quiz['quiz_id']; ?>" class="deck_button">Otwórz</a>
                        <a href="delete_quiz.php?id=<?php echo $quiz['quiz_id']; ?>" class="deck_button" style="background-color: #c62828;" onclick="return confirm('Czy na pewno?')">Usuń</a>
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
