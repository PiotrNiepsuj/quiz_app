<?php
// Author: Ignacy Aleksander Setlak

session_start();

require 'includes/getAvgScore.php';

try {
    if (!isset($_SESSION['id']) || !isset($_SESSION['username']) || !isset($_SESSION['role']))
        throw new Exception('No authorization');

    require 'includes/connect_db.php';

    if (!isset($connection) || !$connection)
        throw new Exception('No connection with the database');

    if (!isset($_SESSION['csrf_token']))
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $role = $_SESSION['role'];

    if ($role !== 'admin' && $role !== 'teacher')
        $teachers = assignedTeachers($connection, $_SESSION['id']);
    else if ($role === 'teacher')
        $students = assignedStudents($connection, $_SESSION['id']);

} catch (Exception|mysqli_sql_exception $e) {
    header('Location: error.php');
    exit;
}

function assignedTeachers($connection, $userId): array
{
    $query = $connection->prepare("
        SELECT username, is_accepted
        FROM users
        INNER JOIN students_assigned_to_teachers
            ON users.user_id = students_assigned_to_teachers.teacher_id
        WHERE student_id = ?
    ");
    $query->bind_param("i", $userId);
    $query->execute();
    $result = $query->get_result();
    $query->close();

    $teachers = [];
    while ($row = $result->fetch_assoc()) {
        $teachers[] = ['username' => $row['username'], 'is_accepted' => $row['is_accepted']];
    }

    return $teachers;
}

function assignedStudents($connection, $userId): array
{
    $query = $connection->prepare("
        SELECT user_id, username
        FROM users
        INNER JOIN students_assigned_to_teachers
            ON users.user_id = students_assigned_to_teachers.student_id
        WHERE teacher_id = ?
    ");
    $query->bind_param("i", $userId);
    $query->execute();
    $result = $query->get_result();
    $query->close();

    $teachers = [];
    while ($row = $result->fetch_assoc()) {
        $teachers[] = [
                'user_id' => $row['user_id'],
                'username' => $row['username']
        ];
    }

    return $teachers;
}

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FiszQuiz - Profil</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="description"
          content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords"
          content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="assets/images/logo.ico">
</head>
<body data-csrf-token="<?= $_SESSION['csrf_token'] ?>">
<header>
    <div class="left">
        <a class="logo_a" href="index.php"><img class="ikonki logo" src="assets/images/logo.png" alt="Logo"></a>
        <a class="none_decor" href="index.php"><p class="logo_text">FiszQuiz</p></a>
    </div>

    <nav class="right">
        <ul class="menu">
            <li id="account" class="ikonki"><img src="assets/uploads/avatars/<?= $_SESSION['avatar_path'] ?? 'default_avatar.png' ?>" class="konto" alt="Konto"></li>
        </ul>
    </nav>
</header>
<main class="teacher-student-flex">
    <div class="back_container one_row">
            <div>
                <a href="account.php" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
    <?php if (isset($teachers)): ?>
        <div class="teacher-student-flex_2">
            <h4 class="added_teachers">Przypisani nauczyciele:</h4>
            <ul id='teachers-list'>
                <?php
                if ($teachers) {
                    foreach ($teachers as $teacher) {
                        $teacherUsername = $teacher['username'];
                        $isAccepted = $teacher['is_accepted'] ? 'zaakceptowano' : 'oczekuje';
                        echo "<li data-teacher='$teacherUsername'>
                                        <span>$teacherUsername - $isAccepted</span> 
                                        <button class='delete-teacher' data-teacher-username='$teacherUsername'>Usuń nauczyciela</button>
                                      </li>";
                    }
                } else {
                    echo "<p id='no-teachers'>Brak przypisanych nauczycieli</p>";
                }
                ?>
            </ul>
            <div class="teacher-student-flex">
                <h4>Przypisz nauczyciela</h4>
                <label for="teacher-username">Nazwa użytkownika nauczyciela:</label><input type="text"
                                                                           id="teacher-username">
                <button id="assign">Przypisz nauczyciela</button>
            </div>
        </div>
        <p id="students-teachers-oprations-communicate"></p>
    <?php endif; ?>

    <?php if (isset($students)): ?>
        <div class="teacher-student-flex_2">
            <h4 class="added_students">Przypisani uczniowie:</h4>
            <ul id="students-list">
                <?php
                if ($students) {
                    foreach ($students as $student) {
                        $studentUsername = $student['username'];
                        $studentsScore = getAvgScore($connection, $student['user_id']);

                        if (!str_contains($studentsScore, '%'))
                            $studentsScore = 'Brak rozwiązanych quizów';

                        echo "<li data-student='$studentUsername'>
                                    <span>$studentUsername</span>
                                    <span>$studentsScore</span>
                                    <button class='delete-student' data-student-username='$studentUsername'>Usuń ucznia</button>
                                  </li>";
                    }
                } else {
                    echo "<p id='no-students'>Brak przypisanych uczniów</p>";
                }
                ?>
            </ul>
        </div>
        <p id="students-teachers-oprations-communicate"></p>
    <?php endif; ?>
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

<script src="assets/js/profile_button.js"></script>
<script src="assets/js/student_teacher_operations.js"></script>
</body>
</html>
