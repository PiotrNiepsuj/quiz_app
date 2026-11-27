<?php
require_once __DIR__ . '/includes/get_base_url.php';
$basePath = getBasePath();

?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FiszQuiz</title>
    <link rel="stylesheet" href="<?= $basePath ?>/assets/css/style.css">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="<?= $basePath ?>/assets/images/logo.ico">
</head>
<body>
    <header>
        <div class="left">
            <a class="logo_a" href="<?= $basePath ?>/index.php"><img class="ikonki logo" src="<?= $basePath ?>/assets/images/logo.png" alt="Logo"></a>
            <a class="none_decor" href="<?= $basePath ?>/index.php"><p class="logo_text">FiszQuiz</p></a>
        </div>
        <nav class="right">
            <ul class="menu">
                <li id="account" class="ikonki"><img src="assets/uploads/avatars/<?= $_SESSION['avatar_path'] ?? 'default_avatar.png' ?>" class="konto" alt="Konto"></li>
            </ul>
        </nav>
    </header>
    <main>
        <div class="main-container">
            <h2 class="cards-title">Jak chcesz się uczyć?</h2>
            <div class="cards-container">
                <a href="quiz_search_page/search.php?tryb=fiszki" class="a_strona_glowna">
                <div class="karta_strona_glowna">
                    <h3>Fiszki</h3>
                    <img class="fiszki" src="<?= $basePath ?>/assets/images/fiszki.png" alt="Fiszki">
                </div>
                </a>
                <a href="quiz_search_page/search.php?tryb=quiz" class="a_strona_glowna">
                <div class="karta_strona_glowna">
                    <h3>Quizy</h3>
                    <img class="quizy" src="<?= $basePath ?>/assets/images/quiz.png" alt="Quizy">
                </div>
                </a>
            </div>
            <div class="info">
                <p class="p_text">
                    Ucz się szybciej. Zapamiętuj na dłużej.
                    Fiszki, które naprawdę działają, dzięki inteligentnemu powtarzaniu uczysz się tylko tego, czego potrzebujesz.<br>
                    Bez chaosu, bez straty czasu.
                </p>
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


    <!-- <a href="quiz_template/template.html">test site</a> -->
    <script src="<?= $basePath ?>/assets/js/profile_button.js"></script>
</body>
</html>
