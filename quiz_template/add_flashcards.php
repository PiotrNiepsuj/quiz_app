<?php
session_start();

include '../includes/connect_db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['question']) && isset($_POST['answear']) && isset($_POST['deckName']) && isset($_POST['choose_categories']) && isset($_SESSION['id'])) {

    $questions = $_POST['question'];
    $answers = $_POST['answear'];
    
    $nonEmptyQuestions = array_filter($questions, function($q) { return !empty(trim($q)); });
    
    if (empty($nonEmptyQuestions)) {
        $_SESSION['error'] = "Błąd: Musisz dodać przynajmniej jedno pytanie!";
        header("Location: add_flashcards.php");
        exit;
    }
    
    foreach($questions as $question_test){
        if(empty(trim($question_test))){
            die("Wszystkie pytania muszą być uzupełnione");
        }
    }
    foreach($answers as $answers_test){
        if(empty(trim($answers_test))){
             die("Wszystkie odpowiedzi muszą być uzupełnione");
        }
    }
    $deckName = $_POST['deckName'];
    $category_id = $_POST['choose_categories'];
    $creator_id = $_SESSION['id'];

    addToDB($deckName, $creator_id, $category_id, $questions, $answers);

    header("Location: add_flashcards.php?success=1");
    exit;
}
elseif (!isset($_SESSION["id"])){
    header("Location: ../login.php");
}
    


function addToDB($deckName, $creator_id, $category_id, $questions, $answers)
{
    global $connection;
    $stmt_flashcard_deck = $connection->prepare("
            INSERT INTO flashcard_decks (flashcard_name, creator_id, category_id)
            VALUES (?,?,?)"
    );
    $stmt_flashcard_deck->bind_param("sii", $deckName, $creator_id, $category_id);
    $stmt_flashcard_deck->execute();

    $maxId = maxID();
    $counter = 0;
    $flashcard_number = 1;
    foreach ($questions as $question) {
        $stmt = $connection->prepare("
                INSERT INTO flashcards (flashcard_deck_id, flashcard_number, flashcard_front, flashcard_back) 
                VALUES (?,?,?,?)"
        );
        $stmt->bind_param("iiss", $maxId, $flashcard_number, $question, $answers[$counter]);
        $stmt->execute();
        $counter += 1;
        $flashcard_number += 1;
    }

}

function maxID()
{
    include '../includes/connect_db.php';

    $sql = "SELECT MAX(flashcard_deck_id) AS max_id FROM flashcard_decks";
    $result = $connection->query($sql);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['max_id'];
    }

    return null;
}


?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Dodaj fiszki - FiszQuiz</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="author" content="Ignacy Aleksander Setlak, Yurii Ukhman">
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
                <a href="../quiz_search_page/search.php?tryb=fiszki" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
        <h1 class="add_flashcard_title">Dodaj nowy zestaw fiszek</h1>

        <?php if (isset($_GET['success'])): ?>
            <p class="echo_success">
                Fiszki zostały pomyślnie opublikowane!
            </p>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <p class="echo_blad">
                <?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?>
            </p>
        <?php endif; ?>

        <form action="./add_flashcards.php" method="post" id="add_form" class="add_quiz_form">
            <div class="form_group">
                <label for="deckName">Nazwa zestawu *</label>
                <input type="text" maxlength="50" id="deckName" name="deckName" placeholder="Np. Stolice Europy" required aria-required="true">
            </div>

            <div class="form_group">
                <label for="category">Kategoria *</label>
                <select id="category" name="choose_categories" required aria-required="true">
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

            <section class="form_group" aria-labelledby="cards_label">
                <h2 id="cards_label" class="form_label">Karty (Pytanie i Odpowiedź) *</h2>
                <div id="questions" class="questions_wrapper">
                    </div>
            </section>

            <div class="form_actions center_add">
                <button type="submit" name="submit" class="register upload_quiz">
                    Opublikuj fiszki
                </button>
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

    <script src="add_flashcards.js"></script>
    <script src="../assets/js/profile_button.js"></script>
</body>
</html>
