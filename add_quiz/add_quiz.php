<?php
session_start();

if(!isset($_SESSION['id'])){
    header("Location: ../login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>


<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Dodaj quiz - FiszQuiz</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="author" content="Ignacy Aleksander Setlak, Yurii Ukhman">
    <meta name="robots" content="all">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <link rel="icon" type="image/x-icon" href="assets/images/logo.ico">
</head>
<body>
    <header>
        <div class="left">
            <a class="logo_a" href="../index.php"><img class="ikonki logo" src="../assets/images/logo.png" alt="Logo"></a>
            <a class="none_decor" href="../index.php"><p class="logo_text">FiszQuiz</p></a>
        </div>
        <nav class="right">
            <ul class="menu">
                <li id="account" class="ikonki"><img src="../assets/uploads/avatars/<?= $_SESSION['avatar_path'] ?? 'default_avatar.png' ?>" class="konto" alt="Konto"></li>
            </ul>
        </nav>
    </header>

    <main class="add_quiz_main">
        <div class="back_container one_row">
            <div>
                <a href="../quiz_search_page/search.php?tryb=quiz" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
        <h2 class="title_password">Dodaj nowy quiz</h2>

        <?php if (isset($_GET['success'])): ?>
            <p class="echo_success">
                Quiz został pomyślnie opublikowany!
            </p>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <p class="echo_blad">
                <?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
            </p>
        <?php endif; ?>

        <form action="add_quiz.php" method="POST" class="add_quiz_form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?? ''; ?>">
            <div class="form_group">
                <label for="quiz_name">Nazwa quizu *</label>
                <input type="text" id="quiz_name" maxlength="50" name="quiz_name" placeholder="Np. Stolice Europy" required>
            </div>

            <div class="form_group">
                <label for="quiz_description">Opis quizu *</label>
                <textarea id="quiz_description" maxlength="80" name="quiz_description" placeholder="Krótki opis o czym jest ten quiz, dla kogo jest przeznaczony..." required></textarea>
            </div>

            <div class="form_group">
                <label for="category">Kategoria *</label>
                <select id="category" name="category" required>
                    <option value="">Wybierz kategorię</option>
                    <option value="1">Chemia</option>
                    <option value="2">Historia</option>
                    <option value="3">Języki</option>
                    <option value="4">Geografia</option>
                    <option value="5">Biologia</option>
                    <option value="6">Matematyka</option>
                    <option value="7">Programowanie</option>
                    <option value="8">Fizyka</option>            
                </select>
            </div>
            <div class="form_group">
                <h3 class="form_label">Pytania i odpowiedzi *</h3>
                <div id="questions" class="questions_wrapper">
                </div>
            </div>

            <div class="center_add">
                <input type="submit" name="submit" value="Opublikuj quiz" class="register upload_quiz">
            </div>
        </form>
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

    <script src="../add_quiz/add_quiz.js"></script>
    <script src="../assets/js/profile_button.js"></script>
</body>
</html>



<?php
require_once('../includes/connect_db.php');

if (isset($_POST['submit'])) {
    $quiz_name = mysqli_real_escape_string($connection, $_POST['quiz_name']);
    $quiz_description = mysqli_real_escape_string($connection, $_POST['quiz_description']);
    $category_id = intval($_POST['category']);
    $creator_id = $_SESSION['id'];
    $questions = isset($_POST['questions']) ? $_POST['questions'] : array();
    $answers = isset($_POST['answers']) ? $_POST['answers'] : array();
    $correct_answers = isset($_POST['correct_answers']) ? $_POST['correct_answers'] : array();

    if (empty($questions)) {
        $_SESSION['error'] = "Błąd: Musisz dodać co najmniej jedno pytanie!";
        header("Location: add_quiz.php");
        exit;
    }

    $result = $connection->query("SELECT MAX(quiz_id) AS max_id FROM quizzes");
    $row = $result->fetch_assoc();
    $quiz_id = ($row['max_id'] ?? 0) + 1;

    $stmt = $connection->prepare("INSERT INTO quizzes (quiz_id, quiz_name, quiz_description, creator_id, category_id) VALUES (?,?,?,?,?)");
    $stmt->bind_param("issii", $quiz_id, $quiz_name, $quiz_description, $creator_id, $category_id);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        $answer_index = 0;
        foreach ($questions as $question_number => $question_content) {
            $question_content = mysqli_real_escape_string($connection, $question_content);
            $current_question_num = $question_number + 1;
            $correct_answer = isset($correct_answers[$current_question_num][0]) ? intval($correct_answers[$current_question_num][0]) : 0;
            
            $insert_question = "INSERT INTO quizzes_questions (quiz_id, question_number, question_content, correct_answer_number) 
                              VALUES ($quiz_id, $current_question_num, '$question_content', $correct_answer)";
            
            if ($connection->query($insert_question) === TRUE) {
                for ($i = 0; $i < 4; $i++) {
                    if (isset($answers[$answer_index])) {
                        $answer_content = mysqli_real_escape_string($connection, $answers[$answer_index]);
                        $insert_answer = "INSERT INTO quizzes_answers (question_number, quiz_id, answer_number, answer_content) 
                                        VALUES ($current_question_num, $quiz_id, " . ($i + 1) . ", '$answer_content')";
                        $connection->query($insert_answer);
                        $answer_index++;
                    }
                }
            }
        }
        header("Location: add_quiz.php?success=1");
        exit;
    } else {
        $_SESSION['error'] = "Błąd: " . $connection->error;
    }
}
?>




<?php
// require_once('../includes/connect_db.php');

// if (isset($_POST['submit'])) {
//     $quiz_name = mysqli_real_escape_string($connection, $_POST['quiz_name']);
//     $quiz_description = mysqli_real_escape_string($connection, $_POST['quiz_description']);
//     $category_id = intval($_POST['category']);
//     $creator_id = $_SESSION['id'];
//     $questions = isset($_POST['questions']) ? $_POST['questions'] : array();
//     $answers = isset($_POST['answers']) ? $_POST['answers'] : array();
//     $correct_answers = isset($_POST['correct_answers']) ? $_POST['correct_answers'] : array();

//     if (empty($questions)) {
//         echo "Błąd: Musisz dodać co najmniej jedno pytanie!";
//         exit;
//     }

//     // Pobierz najwyższe quiz_id i dodaj 1
//     $result = $connection->query("SELECT MAX(quiz_id) AS max_id FROM quizzes");
//     $row = $result->fetch_assoc();
//     $quiz_id = ($row['max_id'] ?? 0) + 1;

//     // Dodawanie quizu do bazy danych z ręcznym ID
//     $stmt = $connection->prepare("INSERT INTO quizzes (quiz_id, quiz_name, quiz_description, creator_id, category_id) VALUES (?,?,?,?,?)");
//     $stmt -> bind_param("issii", $quiz_id, $quiz_name, $quiz_description, $creator_id, $category_id);
//     $stmt -> execute();
    
//     if ($stmt->affected_rows > 0) { 
    

//     // Dodawanie pytań i odpowiedzi
//         $answer_index = 0;
// // Przygotowanie zapytań RAZ przed pętlą (optymalizacja)
// $stmt1 = $connection->prepare("INSERT INTO quizzes_questions (quiz_id, question_number, question_content, correct_answer_number) VALUES (?, ?, ?, ?)");
// $stmt2 = $connection->prepare("INSERT INTO quizzes_answers (question_number, quiz_id, answer_number, answer_content) VALUES (?, ?, ?, ?)");

// if ($stmt1 && $stmt2) {
//     $answer_index = 0;
    
//     foreach ($questions as $question_number => $question_content) {
//         $current_question_num = $question_number + 1;
//         $correct_answer = isset($correct_answers[$current_question_num][0]) ? intval($correct_answers[$current_question_num][0]) : 0;

//         // Bindowanie i wykonanie dla pytania
//         $stmt1->bind_param("iisi", $quiz_id, $current_question_num, $question_content, $correct_answer);
        
//         if ($stmt1->execute()) {
//             // Dodawanie 4 odpowiedzi dla tego pytania
//             for ($i = 1; $i <= 4; $i++) {
//                 if (isset($answers[$answer_index])) {
//                     $answer_content = $answers[$answer_index];
                    
//                     // Bindowanie i wykonanie dla odpowiedzi
//                     $stmt2->bind_param("iiis", $current_question_num, $quiz_id, $i, $answer_content);
                    
//                     if (!$stmt2->execute()) {
//                         echo "Błąd przy wstawianiu odpowiedzi: " . $stmt2->error . "<br>";
//                     }
//                     $answer_index++;
//                 }
//             }
//         } else {
//             echo "Błąd przy wstawianiu pytania: " . $stmt1->error . "<br>";
//         }
//     }
    
//     $stmt1->close();
//     $stmt2->close();
//     header("Location: ../add_quiz/quiz_added.html");
//     exit;
// } else {
//     echo "Błąd przygotowania bazy: " . $connection->error;
// }
//     }
// }
?>