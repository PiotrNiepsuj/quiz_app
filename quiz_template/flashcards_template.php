<?php
session_start();

if (!isset($_SESSION['id'])) {
    header('Location: ../login.php');
}

$action = $_GET["action"] ?? null;

if ($action) {
    header('Content-Type: application/json');
    try {
        if (!isset($_GET['deck_number']))
            throw new Exception('Brak id talii');

        if (isBanned($_GET['deck_number']))
            throw new Exception('Talia zbanowana');


        switch ($action) {
            case "test":
                $flashcards_set = $_GET["deck_number"];
                echo json_encode(load_flashcards_data($flashcards_set));
                break;
            case "save":
                $flashcards_set = $_GET["deck_number"];
                echo json_encode(ifalreadysaved($flashcards_set));
                break;
            case "save_deck":
                $flashcards_set = $_GET["deck_number"];
                echo json_encode(saveToDB($flashcards_set));
                break;
            default:
                echo json_encode(["error" => "Unknown action"]);
                break;
        }
        exit;
    } catch (Exception|mysqli_sql_exception $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}
function load_flashcards_data($flashcards_set): array
{
    include "../includes/connect_db.php";

    $flashcards = [];
    $flashcards_numerated = [];
    $card_number = 0;

    $stmt = $connection->prepare(
            "SELECT * FROM flashcards WHERE flashcards.flashcard_deck_id = ? ORDER BY flashcards.flashcard_deck_id, flashcards.flashcard_number"
    );
    $stmt->bind_param("i", $flashcards_set);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $flashcards[$row['flashcard_front']] = $row['flashcard_back'];
        }
    } else {
        return ["error" => "Brak danych"];
    }

    uasort($flashcards, function () {
        return rand(-1, 1);
    });

    foreach ($flashcards as $flash => $test) {
        $flashcards_numerated[$card_number] = $flash;
        $card_number++;
    }

    return [$flashcards_numerated, $flashcards];
}

function ifalreadysaved($flashcards_set): bool
{
    include "../includes/connect_db.php";
    $user_id = $_SESSION['id'];

    if (isset($flashcards_set) && isset($_SESSION['id'])) {
        $stmt = $connection->prepare(
                "SELECT * FROM flashcard_decks_saved WHERE flashcard_decks_saved.user_id = ? AND flashcard_decks_saved.flashcard_deck_id = ?"
        );
        $stmt->bind_param("ii", $user_id, $flashcards_set);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            return true;
        } else {
            return false;
        }
    }
    return false;
}

function saveToDB($flashcards_set): bool
{
    include "../includes/connect_db.php";

    if (isset($flashcards_set) && isset($_SESSION['id'])) {
        $user_id = $_SESSION['id'];
        $stmt = $connection->prepare(
                "INSERT INTO flashcard_decks_saved(flashcard_deck_id, user_id) VALUES(?, ?)"
        );
        $stmt->bind_param("ii", $flashcards_set, $user_id);
        $stmt->execute();
        return true;
    } else {
        return false;
    }
}
function isBanned(int $flashcardId): bool
{
    include "../includes/connect_db.php";

    if (!isset($connection) || !$connection) {
        throw new Exception("Nie polaczono z baza danych");
    }

    $query = $connection->prepare(
            "SELECT flashcard_deck_id FROM flashcard_decks WHERE flashcard_deck_id = ? AND is_banned = 0"
    );
    $query->bind_param("i", $flashcardId);
    $query->execute();
    $query->store_result();

    $isBanned = $query->num_rows === 0;
    $query->close();

    return $isBanned;
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiszki</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo.ico">
</head>
<body class="flashcards_page">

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

<div id="err_box" class="err_box">
    <div id="save_err"></div>
    <div id="x" class="err_close">Ok</div>
</div>

<main id="page_container" class="flashcards_main">
    <div class="flashcards_header">
        <div class="back_container">
            <div>
                <?php $back = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php'; ?>
                <a href="<?= htmlspecialchars($back, ENT_QUOTES, 'UTF-8') ?>" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
            <div>
                <a id="save_button" class="back_return_btn"><p class="back_return_btn_text">Zapisz talie</p></a>
            </div>
        </div>
    </div>
    <section id="bar_container" class="bar_container">
        <div id="progres_line" class="progress_line">
            <p class="progress_text">licznik kart:</p>
            <div id="current">0</div>
            <p class="progress_text">/</p>
            <div id="max">0</div>
        </div>
    </section>

    <section id="items_container" class="items_container">
        <div class="card_container"></div>

        <div id="correct_container" class="correct_container">
            <div class="ifcorrect" id="incorrect">Źle</div>
            <div class="ifcorrect" id="correct">Dobrze</div>
        </div>

        <div id="optionBox" class="option_box"></div>
        <div id="info_box" class="info_box"></div>
        <div id="loading_box" class="loading_box"></div>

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

<script src="flashcards_template.js"></script>
<script src="../assets/js/profile_button.js"></script>
</body>
</html>