<?php
require('../includes/connect_db.php');
session_start();

// 1. Sprawdzenie, czy użytkownik jest zalogowany
if (!isset($_SESSION['id'])) {
    header("Location: ../error.php");
    exit;
}

// 2. Sprawdzenie, czy ID quizu zostało przesłane w URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: your_quizzes.php?error=invalid_id");
    exit;
}

$user_id = $_SESSION['id'];
$quiz_id = (int)$_GET['id'];

$stmt = $connection->prepare('SELECT quiz_id FROM quizzes WHERE quiz_id = ? AND creator_id = ?');
$stmt->bind_param('ii', $quiz_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Quiz nie istnieje lub użytkownik nie ma do niego uprawnień
    header("Location: your_quizzes.php?error=unauthorized");
    exit;
}

$delete_stmt = $connection->prepare('DELETE FROM quizzes WHERE quiz_id = ? AND creator_id = ?');
$delete_stmt->bind_param('ii', $quiz_id, $user_id);

if ($delete_stmt->execute()) {
    // Sukces - powrót do listy z komunikatem
    header("Location: my_quiz.php?status=deleted");
} else {
    // Błąd bazy danych
    header("Location: my_quiz.php?error=db_error");
}

$stmt->close();
$delete_stmt->close();
$connection->close();
exit;