<?php
session_start();

try {
    include "../includes/connect_db.php";

    $tryb = "fiszki";
    if (isset($_GET["tryb"]) && $_GET["tryb"] === "quiz") {
        $tryb = "quiz";
    }

    $sql = "SELECT category_id, category_name, image_path FROM categories";
    $result = mysqli_query($connection, $sql);
} catch (Throwable $e) {
    header('Location: ../error.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FiszQuiz - Wybierz kategorię</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
            <a class="logo_a" href="../index.php"><img class="ikonki logo" src="../assets/images/logo.png" alt="Logo"></a>
            <a class="none_decor" href="../index.php"><p class="logo_text">FiszQuiz</p></a>
        </div>

    <nav class="right">
        <ul class="menu search_mode_nav" aria-label="Tryb wyszukiwania">
            <li id="account" class="ikonki"><img src="../assets/uploads/avatars/<?= $_SESSION['avatar_path'] ?? 'default_avatar.png' ?>" class="konto" alt="Konto"></li>
        </ul>
    </nav>
</header>

<main class="search_main">
    <div class="back_container">
        <div>
            <a href="../index.php" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
        </div>
        <?php if (isset($_SESSION['id']) && $tryb === "quiz"): ?>
            <div>
                <a class="my_flashcards" href="../my_quiz/my_quiz.php"><p class="back_return_btn_text">Moje quizy</p></a>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['id']) && $tryb === "fiszki"): ?>
            <div class="two_btn">
                <a class="my_flashcards" href="../my_flashcards/my_flashcards.php"><p class="back_return_btn_text">Moje fiszki</p></a>
                <a class="my_flashcards" href="../saved_flashcards.php"><p class="back_return_btn_text">Zapisane fiszki</p></a>
            </div>
        <?php endif; ?>
    </div>
    <section class="search_intro">
        <h2 class="search_title">Wybierz kategorię</h2>
        <p class="search_subtitle">Najpierw wybierz tryb, potem kategorię.</p>
    </section>
    <div class="search-row">
        <a class="search-mode-btn <?php echo $tryb === 'fiszki' ? 'active' : ''; ?>" href="search.php?tryb=fiszki">
            Fiszki
        </a>
        <a class="search-mode-btn <?php echo $tryb === 'quiz' ? 'active' : ''; ?>" href="search.php?tryb=quiz">
            Quiz
        </a>
    </div>
    <section id="siatka" class="search_grid">
    <?php while ($row = mysqli_fetch_assoc($result)) : ?>
        <?php
            $id = (int)$row["category_id"];
            $nazwa = htmlspecialchars($row["category_name"], ENT_QUOTES, 'UTF-8');
            $img = $row["image_path"];
        ?>
        <button type="button" class="karta" data-id="<?php echo $id; ?>" data-nazwa="<?php echo htmlspecialchars($nazwa, ENT_QUOTES, 'UTF-8'); ?>">
            <img class="karta-obraz" src='<?php echo $img; ?>' alt="<?php echo htmlspecialchars($nazwa, ENT_QUOTES, 'UTF-8'); ?>">
            <p class="karta-etykieta"><?php echo htmlspecialchars($nazwa, ENT_QUOTES, 'UTF-8'); ?></p>
        </button>
    <?php endwhile; ?>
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
<script>
const tryb = <?php echo json_encode($tryb); ?>;
</script>
<script src="search.js"></script>
<script src="../assets/js/profile_button.js"></script>
</body>
</html>
