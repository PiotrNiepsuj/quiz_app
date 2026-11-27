<?php
session_start();
header('Content-type: application/json');

require '../includes/connect_db.php';

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_SESSION['id']))
        throw new Exception('Nie ma autoryzacji');

    if (!isset($_POST['csrfToken']) || !isset($_SESSION['csrf_token']) || $_POST['csrfToken'] !== $_SESSION['csrf_token'])
        throw new Exception('Brak autentycznego tokenu');

    if (!isset($_POST['teacherUsername']) && !isset($_POST['studentUsername']))
        throw new Exception('Brak nazwy użytkownika nauczyciela/ucznia');

    if (!isset($connection) || !$connection)
        throw new Exception('Brak połączenia z bazą danych');

    if (isset($_POST['teacherUsername'])) {
        if (!tryToDeleteTeacher($connection, $_POST['teacherUsername'], $_SESSION['id']))
            throw new Exception('Nie udało się usunąć nauczyciela');
    } else if (isset($_POST['studentUsername'])) {
        if (!tryToDeleteStudent($connection, $_POST['studentUsername'], $_SESSION['id']))
            throw new Exception('Nie udało się usunąć ucznia');
    }

    $connection->close();

    echo json_encode(['success' => true]);
    exit;

} catch (Throwable $e) {
    if (isset($connection) && $connection)
        $connection->close();

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    exit;
}

function tryToDeleteTeacher($connection, $teacherUsername, $studentId): bool
{
    $query = $connection->prepare("
        DELETE students_assigned_to_teachers FROM students_assigned_to_teachers
        INNER JOIN users
            ON students_assigned_to_teachers.teacher_id = users.user_id
        WHERE username = ? AND student_id = ?
    ");
    $query->bind_param('si', $teacherUsername, $studentId);
    $query->execute();
    $isDeleted = (bool)$query->affected_rows;
    $query->close();
    return $isDeleted;
}

function tryToDeleteStudent($connection, $studentUsername, $teacherId): bool
{
    $query = $connection->prepare("
        DELETE students_assigned_to_teachers FROM students_assigned_to_teachers
        INNER JOIN users
            ON students_assigned_to_teachers.student_id = users.user_id
        WHERE username = ? AND teacher_id = ?
    ");
    $query->bind_param('si', $studentUsername, $teacherId);
    $query->execute();
    $isDeleted = (bool)$query->affected_rows;
    $query->close();
    return $isDeleted;
}
