<?php
header('Content-Type: application/json');
session_start();

try {
    if (!isset($_SESSION['id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        throw new Exception('Brak autoryzacji.');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Niepoprawna metoda zapytania.');
    }

    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);

    if (!is_array($payload)) {
        throw new Exception('Niepoprawne dane.');
    }

    $csrfToken = $payload['csrf_token'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        throw new Exception('Nieprawidlowy token CSRF.');
    }

    $quizId = isset($payload['quiz_id']) ? (int)$payload['quiz_id'] : 0;
    $action = $payload['action'] ?? '';

    if ($quizId <= 0 || ($action !== 'ban' && $action !== 'unban')) {
        throw new Exception('Nieprawidlowe parametry.');
    }

    require '../includes/connect_db.php';

    if (!isset($connection) || !$connection) {
        throw new Exception('Brak polaczenia z baza danych.');
    }

    $isBanned = $action === 'ban' ? 1 : 0;

    $query = $connection->prepare('UPDATE quizzes SET is_banned = ? WHERE quiz_id = ?');
    if (!$query) {
        throw new Exception('Blad zapytania.');
    }

    $query->bind_param('ii', $isBanned, $quizId);
    $query->execute();

    if ($query->affected_rows < 1) {
        $checkQuery = $connection->prepare('SELECT quiz_id FROM quizzes WHERE quiz_id = ?');
        $checkQuery->bind_param('i', $quizId);
        $checkQuery->execute();
        $exists = $checkQuery->get_result()->num_rows > 0;
        $checkQuery->close();

        if (!$exists) {
            throw new Exception('Nie znaleziono quizu.');
        }
    }

    $query->close();

    echo json_encode([
        'success' => true,
        'is_banned' => $isBanned,
        'message' => $isBanned === 1 ? 'Quiz zostal zbanowany.' : 'Zdjeto bana z quizu.'
    ]);
    exit;
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}
