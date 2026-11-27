<?php
require ('../includes/connect_db.php');
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my_flashcards.php?error=invalid_id");
    exit;
}

$deck_id = (int)$_GET['id'];
$user_id = $_SESSION['id'];

$stmt = $connection->prepare('SELECT flashcard_deck_id FROM flashcard_decks WHERE flashcard_deck_id = ? AND creator_id = ?');
$stmt->bind_param('ii', $deck_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: my_flashcards.php?error=unauthorized");
    exit;
}

$delete_stmt = $connection->prepare('DELETE FROM flashcard_decks WHERE flashcard_deck_id = ? AND creator_id = ?');
$delete_stmt->bind_param('ii', $deck_id, $user_id);
$delete_stmt->execute();

header("Location: my_flashcards.php");
exit;
