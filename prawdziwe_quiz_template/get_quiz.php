<?php
require_once '../includes/connect_db.php';

// Sprawdzenie czy user_id jest dostępny (z sesji)
session_start();
if(!isset($_SESSION['id'])) {
    header('Location: ../error.php');
    exit;
}
$user_id = $_SESSION['id'];

// Obsługa preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Sprawdzenie czy są wymagane parametry
if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['quiz_id'])) {
    http_response_code(400);
    die(json_encode([
        'success' => false,
        'message' => 'Brak wymaganego parametru: quiz_id'
    ]));
}

$quiz_id = intval($_GET['quiz_id']);
$mode = $_GET['mode'] ?? 'sequential'; // Domyślnie sekwencyjnie
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Walidacja quiz_id
if ($quiz_id <= 0) {
    http_response_code(400);
    die(json_encode([
        'success' => false,
        'message' => 'Niepoprawne ID quizu'
    ]));
}

// Pobranie informacji o quizie
$stmt = $connection->prepare('
    SELECT quiz_id, quiz_name, quiz_description, is_banned
    FROM quizzes
    WHERE quiz_id = ?
');
$stmt->bind_param('i', $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
$quiz_info = $result->fetch_assoc();
$stmt->close();

if (!$quiz_info) {
    http_response_code(404);
    die(json_encode([
        'success' => false,
        'message' => 'Quiz nie znaleziony'
    ]));
}

if ((int)$quiz_info['is_banned'] === 1 && !$isAdmin) {
    http_response_code(403);
    die(json_encode([
        'success' => false,
        'message' => 'Quiz jest zbanowany'
    ]));
}

unset($quiz_info['is_banned']);

// Pobranie pytań dla quizu
$stmt = $connection->prepare('
    SELECT qq.question_number, qq.question_content, qq.correct_answer_number
    FROM quizzes_questions qq
    WHERE qq.quiz_id = ?
    ORDER BY qq.question_number ASC
');
$stmt->bind_param('i', $quiz_id);
$stmt->execute();
$result = $stmt->get_result();
$questions = [];
while ($row = $result->fetch_assoc()) {
    $questions[] = $row;
}
$stmt->close();

if (empty($questions)) {
    http_response_code(404);
    die(json_encode([
        'success' => false,
        'message' => 'Quiz nie zawiera pytań'
    ]));
}

// Losowanie porządku pytań jeśli mode = 'random'
if ($mode === 'random') {
    shuffle($questions);
}

// Pobranie odpowiedzi dla każdego pytania
$questions_with_answers = [];
foreach ($questions as $question) {
    $stmt = $connection->prepare('
        SELECT answer_number, answer_content
        FROM quizzes_answers
        WHERE quiz_id = ? AND question_number = ?
        ORDER BY answer_number ASC
    ');
    $stmt->bind_param('ii', $quiz_id, $question['question_number']);
    $stmt->execute();
    $result = $stmt->get_result();
    $answers = [];
    while ($row = $result->fetch_assoc()) {
        $answers[] = $row;
    }
    $stmt->close();

    // Losowanie odpowiedzi jeśli mode = 'random'
    if ($mode === 'random') {
        // Przechowujemy mapowanie oryginalnych numerów
        $original_numbers = array_column($answers, 'answer_number');
        shuffle($answers);
        // Aktualizujemy numery odpowiedzi aby były kolejne 1,2,3,4
        foreach ($answers as $key => $answer) {
            $answers[$key]['original_number'] = $answer['answer_number'];
            $answers[$key]['answer_number'] = $key + 1;
        }
    }

    $question['answers'] = $answers;
    // Nie wysyłamy correct_answer_number do frontendu dla bezpieczeństwa
    unset($question['correct_answer_number']);
    $questions_with_answers[] = $question;
}

// Zwrócenie wyniku
echo json_encode([
    'success' => true,
    'quiz_id' => $quiz_info['quiz_id'],
    'quiz_name' => $quiz_info['quiz_name'],
    'quiz_description' => $quiz_info['quiz_description'],
    'total_questions' => count($questions_with_answers),
    'questions' => $questions_with_answers,
    'mode' => $mode
]);
