<?php
session_start();
require '../includes/connect_db.php';

$status = 'error';
$title = 'Coś poszło nie tak';
$message = 'Spróbuj ponownie później.';
$actionHref = '../index.php';
$actionLabel = 'Wróć na stronę główną';

try {
    if (!isset($_SESSION['id']) || !isset($_SESSION['role'])) {
        $status = 'unauthorized';
        $title = 'Zaloguj się';
        $message = 'Aby potwierdzić przypisanie ucznia, zaloguj się na konto nauczyciela.';
        $actionHref = '../login.php';
        $actionLabel = 'Przejdź do logowania';
        throw new Exception('STOP_RENDER_ONLY');
    }

    if ($_SESSION['role'] !== 'teacher') {
        $status = 'not a teacher';
        $title = 'Nie jesteś nauczycielem';
        $message = 'Zaloguj się jako nauczyciel.';
        $actionHref = '../login.php';
        $actionLabel = 'Przejdź do logowania';
        throw new Exception('STOP_RENDER_ONLY');
    }

    if (!isset($_GET['token'])) {
        $status = 'invalid';
        $title = 'Nieprawidłowy link';
        $message = 'Link weryfikacyjny jest niepoprawny.';
        throw new Exception('STOP_RENDER_ONLY');
    }

    if (!isset($connection) || !$connection)
        throw new Exception('DB');

    $rawToken = $_GET['token'];
    $tokenHash = hash('sha256', $rawToken);

    if (isCorrectAccount($connection, $_SESSION['id'], $tokenHash)) {
        setVerified($connection, $tokenHash);

        $status = 'success';
        $title = 'Gotowe!';
        $message = 'Przypisanie ucznia zostało pomyślnie potwierdzone.';
        $actionHref = '../account.php';
        $actionLabel = 'Przejdź do konta';
    } else {
        $status = 'invalid';
        $title = 'To nie Twoje zgłoszenie';
        $message = 'Ten link jest przypisany do innego konta nauczyciela.';
    }

    $connection->close();
} catch (mysqli_sql_exception|Exception $e) {
    if (isset($connection) && $connection)
        $connection->close();

    if ($e->getMessage() !== 'STOP_RENDER_ONLY') {
        $status = 'error';
        $title = 'Błąd systemu';
        $message = 'Wystąpił nieoczekiwany błąd. Spróbuj ponownie później.';
    }
}

function isCorrectAccount($connection, $currentId, $tokenHash): bool
{
    $query = $connection->prepare("
        SELECT user_id, NOW() > students_assigned_to_teachers.verification_token_expires_at AS is_token_expired
        FROM users
        INNER JOIN students_assigned_to_teachers
            ON users.user_id = students_assigned_to_teachers.teacher_id
        WHERE verification_token_hash = ?
    ");
    $query->bind_param("s", $tokenHash);
    $query->execute();
    $result = $query->get_result();
    $query->close();
    if ($result->num_rows === 0) {
        throw new Exception('Taki token nie istnieje');
    } else {
        $row = $result->fetch_assoc();
        if ($row['is_token_expired']) {
            throw new Exception("Token przedawniony");
        } else {
            return (int)$row['user_id'] === (int)$currentId;
        }
    }
}

function setVerified($connection, $tokenHash): void
{
    $query = $connection->prepare("
        UPDATE students_assigned_to_teachers 
        SET 
            verified_at = NOW(), 
            is_accepted = 1,
            verification_token_expires_at = NULL,
            verification_token_hash = NULL
        WHERE 
            verification_token_hash = ?
            AND is_accepted = 0
            AND verified_at IS NULL
    ");
    $query->bind_param("s", $tokenHash);
    $query->execute();
    $query->close();
}

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="referrer" content="no-referrer">
    <title>Weryfikacja konta</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="author" content="Ignacy Aleksander Setlak, Yurii Ukhman">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo.ico">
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

<main class="verify_student_main">
    <div class="container_flex verify_student_flex">
        <div class="container_blue verify_student_blue"> 
                <h2 class="verify_student_title">
                    <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <p class="verify_student_text"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <a href="<?= htmlspecialchars($actionHref, ENT_QUOTES, 'UTF-8') ?>" class="verify_student_link">
                    <?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?>
                </a>
        </div>
    </div>
</main>

<footer>
    <div class="footer_container">
        <p class="kontakt">Kontakt:</p>
        <p class="telefon">tel: +48 671 692 137</p>
        <p class="adres">Główna siedziba: Chorzowska 5 Gliwice </p>
        <a class="email" href="mailto:jakis.mail@gmail.com">email: jakis.mail@gmail.com</a>
        <p class="copyright">Copyright © 2025-2026 | Motorola Science Cup | Team Kursanci</p>
    </div>
</footer>
<script src="../assets/js/profile_button.js"></script>
</body>
</html>