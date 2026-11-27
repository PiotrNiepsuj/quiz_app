<?php
// 1. Zawsze na samym początku, aby uniknąć problemów z nagłówkami
session_start();
if(!isset($_SESSION['id'])) {
    header('Location: ../error.php');
    exit;
}
header('Content-Type: application/json');

// Wyciszenie błędów wyświetlanych, by nie psuły JSONa (błędy będą w logach serwera)
ini_set('display_errors', 0);

require_once '../includes/connect_db.php';

$user_id = $_SESSION['id'];

// Obsługa preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Tylko metoda POST']));
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['quiz_id']) || !isset($input['answers'])) {
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Brak danych']));
}

$quiz_id = intval($input['quiz_id']);
$user_answers = $input['answers'] ?? [];

// 1. Pobranie poprawnych odpowiedzi (Poprawiono błąd składni $row)
$stmt = $connection->prepare('SELECT question_number, correct_answer_number FROM quizzes_questions WHERE quiz_id = ?');
$stmt->bind_param('i', $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
$correct_answers = [];
while ($row = $result->fetch_assoc()) {
    $correct_answers[$row['question_number']] = $row['correct_answer_number'];
}
$stmt->close();

if (empty($correct_answers)) {
    die(json_encode(['success' => false, 'message' => 'Quiz nie istnieje lub brak pytań']));
}

// 2. Obliczanie wyniku
$correct_count = 0;
$total_questions = count($correct_answers);

foreach ($user_answers as $answer) {
    $q_num = intval($answer['question_number']);
    $chosen = intval($answer['chosen_answer_number']);
    
    if (isset($correct_answers[$q_num]) && $chosen === intval($correct_answers[$q_num])) {
        $correct_count++;
    }
}

// 3. ZAPIS DO BAZY (Tylko jeśli user zalogowany)
if ($user_id) {
    // Pobranie numeru próby (Poprawiono błąd składni $row)
    $stmt = $connection->prepare('SELECT MAX(attempt_number) as max_attempt FROM users_answers WHERE user_id = ? AND quiz_id = ?');
    $stmt->bind_param('ii', $user_id, $quiz_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $attempt_number = ($res['max_attempt'] ?? 0) + 1;
    $stmt->close();

    // Zapis każdej odpowiedzi z użyciem ON DUPLICATE KEY UPDATE
    $stmt = $connection->prepare('
        INSERT INTO users_answers 
        (user_id, quiz_id, attempt_number, question_number, chosen_answer_number)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE chosen_answer_number = VALUES(chosen_answer_number)
    ');

    foreach ($user_answers as $answer) {
        $q_num = intval($answer['question_number']);
        $chosen = intval($answer['chosen_answer_number']);
        // Binda parametry raz, wykonaj wiele razy (wydajność)
        $stmt->bind_param('iiiii', $user_id, $quiz_id, $attempt_number, $q_num, $chosen);
        $stmt->execute();
    }
    $stmt->close();
}

// 4. Statystyki ogólne quizu
$update_stmt = $connection->prepare('UPDATE quizzes SET users_solved = users_solved + 1 WHERE quiz_id = ?');
$update_stmt->bind_param('i', $quiz_id);
$update_stmt->execute();
$update_stmt->close();

$percentage = $total_questions > 0 ? round(($correct_count / $total_questions) * 100, 2) : 0;

echo json_encode([
    'success' => true,
    'correct_answers' => $correct_count,
    'total_questions' => $total_questions,
    'percentage' => $percentage,
    'message' => "Wynik: $correct_count/$total_questions ($percentage%)"
]);