<?php
session_start();
require "includes/connect_db.php";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

$category_id = 0;
$category_name = "";

if (isset($_GET["category_id"])) {
    $category_id = (int)$_GET["category_id"];
}

$stmt = $connection->prepare("SELECT category_name FROM categories WHERE category_id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $category_name = $row["category_name"];
}
$stmt->close();

if ($isAdmin) {
    $stmt = $connection->prepare("
        SELECT 
            flashcard_deck_id, 
            flashcard_name, 
            flashcard_decks.is_banned,
            users.username AS creator_username
        FROM flashcard_decks
        INNER JOIN users 
            ON flashcard_decks.creator_id = users.user_id
        WHERE category_id = ? ORDER BY flashcard_deck_id DESC
    ");
} else {
    $stmt = $connection->prepare("
        SELECT 
            flashcard_deck_id, 
            flashcard_name, 
            0 AS is_banned,
            users.username AS creator_username
        FROM flashcard_decks 
        INNER JOIN users 
            ON flashcard_decks.creator_id = users.user_id
        WHERE category_id = ? AND flashcard_decks.is_banned = 0 
        ORDER BY flashcard_deck_id DESC"
    );
}
$stmt->bind_param("i", $category_id);
$stmt->execute();
$decks = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Talie fiszek</title>
    <link rel="stylesheet" href="assets/css/style.css">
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

<main class="decks_main" data-csrf-token="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="back_container">
        <div>
            <a href="quiz_search_page/search.php?tryb=fiszki" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
        </div>
    </div>
    <p id="deck-action-message" style="display:none;"></p>
    <div class="decks_intro">
        <h2 class="decks_title">Talie fiszek</h2>
        <p class="decks_category"><?php echo htmlspecialchars($category_name, ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <a class="create" href="quiz_template/add_flashcards.php"><p class="create_text">Utwórz fiszki</p></a>
    <div id="siatka" class="decks_grid">
        <?php while ($deck = $decks->fetch_assoc()): ?>
            <div class="karta deck_card" id="deck-card-<?= (int)$deck['flashcard_deck_id'] ?>">
                <p class="karta-etykieta deck_name">
                    <?php echo htmlspecialchars($deck["flashcard_name"], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <p class="quiz_creator">
                    <?php echo 'Autor: ' . htmlspecialchars($deck["creator_username"], ENT_QUOTES, 'UTF-8'); ?>
                </p>

                <?php if (!$isAdmin || (int)$deck['is_banned'] === 0): ?>
                    <a class="deck_button" href="quiz_template/flashcards_template.php?deck_id=<?php echo (int)$deck["flashcard_deck_id"]; ?>">
                        Otwórz talie
                    </a>
                <?php else: ?>
                    <p class="deck-banned-text">Talia jest zbanowana</p>
                <?php endif; ?>

                <?php if ($isAdmin) : ?>
                    <button
                        class="ban-deck-btn"
                        data-deck-id="<?= (int)$deck['flashcard_deck_id'] ?>"
                        data-action="<?= (int)$deck['is_banned'] === 1 ? 'unban' : 'ban' ?>"
                    >
                        <?= (int)$deck['is_banned'] === 1 ? 'Odbanuj' : 'Zbanuj' ?>
                    </button>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    </div>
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

<script src="assets/js/profile_button.js"></script>
<?php if ($isAdmin): ?>
    <script src="assets/js/ban_flashcard_deck.js"></script>
<?php endif; ?>
</body>
</html>
