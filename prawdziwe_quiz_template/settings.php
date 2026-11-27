<?php
session_start();
if(!isset($_SESSION['id'])) {
    header('Location: ../login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ustawienia Quizu - FiszQuiz</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo.ico">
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
        <div class="back_container one_row">
            <div>
                <?php $back = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php'; ?>
                <a href="<?= htmlspecialchars($back, ENT_QUOTES, 'UTF-8') ?>" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
    <section class="search_intro">
        <h2 class="search_title">Wybierz tryb quizu</h2>
        <p class="search_subtitle">Zdecyduj, w jaki sposób chcesz zmierzyć się z pytaniami.</p>
    </section>

    <div id="modeSelector" class="mode_container">
        <button class="mode-button" data-mode="sequential" type="button">
            <h3>Sekwencyjnie</h3>
            <p>Pytania w ustalonej kolejności</p>
        </button>
        <button class="mode-button" data-mode="random" type="button">
            <h3>Losowo</h3>
            <p>Pytania w losowej kolejności</p>
        </button>
    </div>

    <div class="action_container">
        <button id="startButton" class="start_quiz_btn" disabled>Rozpocznij Quiz</button>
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

    <script>
        const quizId = new URLSearchParams(window.location.search).get('quiz_id') || 1;
        let selectedMode = null;

        const modeButtons = document.querySelectorAll('.mode-button');
        const startButton = document.getElementById('startButton');

        modeButtons.forEach(button => {
            button.addEventListener('click', () => {
                modeButtons.forEach(btn => btn.classList.remove('active'));
                button.classList.add('active');
                
                selectedMode = button.dataset.mode;
                startButton.disabled = false;
            });
        });

        startButton.addEventListener('click', () => {
            if (selectedMode) {
                sessionStorage.setItem('quizMode', selectedMode);
                sessionStorage.setItem('quizId', quizId);
                window.location.href = `quiz.php?quiz_id=${quizId}&mode=${selectedMode}`;
            }
        });
    </script>
    <script src="../assets/js/profile_button.js"></script>
</body>
</html>
