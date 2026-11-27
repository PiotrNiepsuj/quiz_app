<?php
session_start();
try {
    if (!isset($_SESSION['id']))
        throw new Exception('not logged in');

    require '../actions/update_streak.php';
} catch (Exception) {
    header('Location: ../login.php');
}

?>
<!DOCTYPE html>
<html lang="pl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz - FiszQuiz</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo.ico">
</head>

<body class="search_page quiz_view">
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
    <div id="loadingMessage" class="quiz_loader">Ładowanie pytań...</div>

    <div id="quizContent" class="quiz_container" style="display: none;">
        <div class="center_quiz">
        <h1 id="quizTitle" class="search_title"></h1>
        <p id="quizDescription" class="search_subtitle"></p>
        </div>

        <div id="errorMessage" class="error_msg" style="display: none;"></div>

        <div class="question_card">
            <h2 id="questionNumber"></h2>
            <p id="questionText"></p>
            <div id="answersContainer" class="answers_grid"></div>
        </div>

        <div class="quiz_nav_buttons">
            <button id="backButton" class="btn_back" style="display: none;">← Wróć</button>
            <button id="nextButton" class="btn_next" disabled>Dalej →</button>
        </div>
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
        // Pobierz quiz
        const params = new URLSearchParams(window.location.search);
        const quizId = params.get('quiz_id') || 1;
        const mode = params.get('mode') || 'sequential';
        const apiBase = './';

        let quizData = null;
        let currentQuestionIndex = 0;
        let selectedAnswers = {};
        let isAnswerSelected = false;

        // Elementy DOM
        const loadingMessage = document.getElementById('loadingMessage');
        const quizContent = document.getElementById('quizContent');
        const errorMessage = document.getElementById('errorMessage');
        const questionNumber = document.getElementById('questionNumber');
        const questionText = document.getElementById('questionText');
        const answersContainer = document.getElementById('answersContainer');
        const quizTitle = document.getElementById('quizTitle');
        const quizDescription = document.getElementById('quizDescription');
        const nextButton = document.getElementById('nextButton');
        const backButton = document.getElementById('backButton');

        // Pobierz quiz
        async function loadQuiz() {
            try {
                const response = await fetch(`${apiBase}/get_quiz.php?quiz_id=${quizId}&mode=${mode}`);
                const data = await response.json();

                if (!data.success) {
                    showError(data.message || 'Błąd podczas ładowania quizu');
                    return;
                }

                quizData = data;
                loadingMessage.style.display = 'none';
                quizContent.style.display = 'block';

                // Załaduj pierwsze pytanie
                loadQuestion(0);

            } catch (error) {
                showError('Błąd połączenia: ' + error.message);
            }
        }

        // Załaduj pytanie
        function loadQuestion(index) {
            if (!quizData || !quizData.questions[index]) return;

            currentQuestionIndex = index;
            const question = quizData.questions[index];

            // Nagłówek
            quizTitle.textContent = quizData.quiz_name;
            quizDescription.textContent = quizData.quiz_description || '';

            // Pytanie
            questionNumber.textContent = `Pytanie ${index + 1} z ${quizData.total_questions}`;
            questionText.textContent = question.question_content;


            // Odpowiedzi
            renderAnswers(question.answers);

            // Buttony
            updateButtons();

            // Sprawdź czy jest już zaznaczona odpowiedź
            const selected = selectedAnswers[question.question_number];
            if (selected) {
                const btn = document.querySelector(`[data-original="${selected}"]`);
                if (btn) selectAnswerUI(btn);
            }
        }

        // Render odpowiedzi
        function renderAnswers(answers) {
            answersContainer.innerHTML = '';
            answers.forEach(answer => {
                const btn = document.createElement('button');
                btn.className = 'answer-option';
                btn.dataset.answer = answer.answer_number;
                // Przechowaj original_number jeśli istnieje (dla trybu random)
                const originalNumber = answer.original_number || answer.answer_number;
                btn.dataset.original = originalNumber;
                btn.style.display = 'block';
                btn.style.width = '100%';
                btn.style.padding = '10px';
                btn.style.margin = '5px 0';
                btn.style.textAlign = 'left';
                btn.textContent = answer.answer_content;
                // Wysyłaj original_number zamiast answer_number
                btn.addEventListener('click', () => selectAnswer(btn, originalNumber));
                answersContainer.appendChild(btn);
            });
        }

        // Wybierz odpowiedź
        function selectAnswer(btn, answerNumber) {
            selectAnswerUI(btn);
            const question = quizData.questions[currentQuestionIndex];
            selectedAnswers[question.question_number] = answerNumber;
            isAnswerSelected = true;
            nextButton.disabled = false;
        }

        // UI wyboru
        function selectAnswerUI(btn) {
            document.querySelectorAll('.answer-option').forEach(b => b.style.backgroundColor = '');
            btn.style.backgroundColor = '#667eea';
            btn.style.color = 'white';
        }

        // Update buttons
        function updateButtons() {
            backButton.style.display = currentQuestionIndex === 0 ? 'none' : 'block';
            nextButton.textContent = currentQuestionIndex === quizData.total_questions - 1 ? 'Zakończ →' : 'Dalej →';
            nextButton.disabled = !isAnswerSelected;
        }

        // Następne pytanie
        nextButton.addEventListener('click', () => {
            if (currentQuestionIndex < quizData.total_questions - 1) {
                isAnswerSelected = false;
                loadQuestion(currentQuestionIndex + 1);
            } else {
                finishQuiz();
            }
        });

        // Poprzednie pytanie
        backButton.addEventListener('click', () => {
            if (currentQuestionIndex > 0) {
                isAnswerSelected = false;
                loadQuestion(currentQuestionIndex - 1);
            }
        });

        // Zakończy quiz
        async function finishQuiz() {
            const answers = [];
            quizData.questions.forEach(q => {
                if (selectedAnswers[q.question_number]) {
                    answers.push({
                        question_number: q.question_number,
                        chosen_answer_number: selectedAnswers[q.question_number]
                    });
                }
            });

            try {
                loadingMessage.style.display = 'block';
                quizContent.style.display = 'none';

                const response = await fetch(`${apiBase}/save_result.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        quiz_id: quizId,
                        answers: answers
                    })
                });

                const data = await response.json();

                if (!data.success) {
                    showError(data.message || 'Błąd podczas zapisywania wyniku');
                    loadingMessage.style.display = 'none';
                    quizContent.style.display = 'block';
                    return;
                }

                // Zapisz wynik do sessionStorage
                sessionStorage.setItem('quizResult', JSON.stringify(data));

                // Przejdź do wyników
                window.location.href = `results.php?quiz_id=${quizId}`;

            } catch (error) {
                showError('Błąd połączenia: ' + error.message);
                loadingMessage.style.display = 'none';
                quizContent.style.display = 'block';
            }
        }

        // Pokaż błąd
        function showError(msg) {
            errorMessage.textContent = msg;
            errorMessage.style.display = 'block';
        }

        // Inicjalizacja
        loadQuiz();
    </script>
    <script src="../assets/js/profile_button.js"></script>
</body>

</html>
