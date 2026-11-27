<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wyniki Quizu - FiszQuiz</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo.ico">
</head>
<body class="search_page results_view">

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
        <ul class="menu search_mode_nav">
            <li id="account" class="ikonki">
                <img src="../assets/uploads/avatars/<?= $_SESSION['avatar_path'] ?? 'default_avatar.png' ?>" class="konto" alt="Konto">
            </li>
        </ul>
    </nav>
</header>

<main class="search_main results_page">
        <div class="back_container one_row">
            <div>
                <a href="../quiz_search_page/search.php?tryb=quiz" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
    <section class="results_container">
        <div class="center_quiz">
            <h1 class="search_title">Quiz Ukończony!</h1>
        </div>
        <div id="resultsContent" class="results_card">
            <div class="score_box">
                <h2 id="scorePercentage"></h2>
                <p id="scoreFraction"></p>
            </div>
            
            <p id="resultsMessage"></p>

            <div class="results_details">
                <p class="good_answer">Poprawne odpowiedzi: <strong id="correctCount"></strong></p>
                <p class="count_question">Łącznie pytań: <strong id="totalCount"></strong></p>
                <p class="percent">Procent: <strong id="resultPercentage"></strong></p>
            </div>

            <button id="restartButton" class="btn_simple">Spróbuj ponownie</button>
        </div>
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
        // Wyniki quizu
        const params = new URLSearchParams(window.location.search);
        const quizId = params.get('quiz_id') || 1;

        const resultsContent = document.getElementById('resultsContent');
        const errorMessage = document.getElementById('errorMessage');
        const scorePercentage = document.getElementById('scorePercentage');
        const scoreFraction = document.getElementById('scoreFraction');
        const resultsMessage = document.getElementById('resultsMessage');
        const correctCount = document.getElementById('correctCount');
        const totalCount = document.getElementById('totalCount');
        const resultPercentage = document.getElementById('resultPercentage');
        const restartButton = document.getElementById('restartButton');

        // Pobierz wynik z sessionStorage
        const resultJson = sessionStorage.getItem('quizResult');
        if (!resultJson) {
            errorMessage.textContent = 'Brak wyników. Przejdź do quizu.';
            resultsContent.style.display = 'none';
        } else {
            const result = JSON.parse(resultJson);
            displayResults(result);
        }

        // Wyświetl wyniki
        function displayResults(result) {
            const percentage = result.percentage;
            const correct = result.correct_answers;
            const total = result.total_questions;

            // Wynik
            scorePercentage.textContent = `${percentage}%`;
            scoreFraction.textContent = `${correct} / ${total} pytań`;

            // Wiadomość
            let message = '';
            if (percentage === 100) {
                message = 'Doskonale! Masz 100% prawidłowych odpowiedzi!';
            } else if (percentage >= 80) {
                message = 'Świetnie! Bardzo dobry wynik!';
            } else if (percentage >= 60) {
                message = 'Dobrze! Lekka poprawa i będzie idealnie.';
            } else if (percentage >= 40) {
                message = 'Nieźle, ale jest miejsce na poprawę.';
            } else {
                message = 'Musisz poćwiczyć bardziej. Nie poddawaj się!';
            }
            resultsMessage.textContent = message;

            // Szczegóły
            correctCount.textContent = correct;
            totalCount.textContent = total;
            resultPercentage.textContent = `${percentage}%`;
        }

        // Spróbuj ponownie
        restartButton.addEventListener('click', () => {
            sessionStorage.removeItem('quizResult');
            window.location.href = `settings.php?quiz_id=${quizId}`;
        });
    </script>
    <script src="../assets/js/profile_button.js"></script>
</body>

</html>
