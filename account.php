<?php
// Author: Ignacy Aleksander Setlak

session_start();

require 'includes/getAvgScore.php';

try {
    if (!isset($_SESSION['id']))
        throw new Exception('No authorization');

    require 'includes/connect_db.php';

    if (!isset($connection) || !$connection)
        throw new Exception('No connection with the database');

    if (!isset($_SESSION['csrf_token']))
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $userData = getData($connection, $_SESSION['id']);
    $username = $_SESSION['username'];
    [$email, $role, $streak, $lastStreakDay, $avatarPath] = $userData;
} catch (Exception|mysqli_sql_exception $e) {
    header('Location: error.php');
    exit;
}

function getData($connection, $userId)
{
    $query = $connection->prepare("
        SELECT
            email,
            role_name,
            streak,
            last_streak_day,
            COALESCE(avatar_path, 'default_avatar.png')
        FROM users
        INNER JOIN roles
            ON roles.role_id = users.user_role_id
        WHERE user_id = ?
    ");
    $query->bind_param("i", $userId);
    $query->execute();
    $result = $query->get_result();
    $query->close();

    if ($result->num_rows === 0)
        throw new Exception('No users data found');

    return $result->fetch_row();
}
$back_url = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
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

<main class="account_main">
        <div class="back_container one_row">
            <div>
                <a href="index.php" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
    <div class="container_flex profile_flex">
        <div class="container_blue profile_blue">
            <h2 class="title_password">Mój profil</h2>

            <div class="profile_avatar_wrapper">
                <img src="assets/uploads/avatars/<?= $avatarPath ?>" alt="zdjęcie profilowe" id="avatar"
                     class="profile_avatar">
                <button id="change-avatar" class="profile_btn"
                        data-csrf-token="<?= $_SESSION['csrf_token'] ?>">Zmień zdjęcie
                </button>
            </div>

            <div class="profile_info">
                <div class="profile_row">
                    <span class="profile_label">Nazwa użytkownika:</span>
                    <span class="profile_value"
                          id="show-username"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="profile_row">
                    <span class="profile_label">E-mail:</span>
                    <span class="profile_value"
                          id="show-email"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="profile_row">
                    <span class="profile_label">🔥 Streak:</span>
                    <span class="profile_value profile_streak" id="show-streak"><?= $streak ?></span>
                </div>
                <div class="profile_row">
                    <span class="profile_label">Średni wynik quizów:</span>
                    <span class="profile_value" id="show-email"><?= getAvgScore($connection, $_SESSION['id']) ?></span>
                </div>
                <div class="profile_row">
                    <span class="profile_label">Typ konta:</span>
                    <span class="profile_value" id="show-role">
                        <span class="profile_role_badge <?= $role === 'free' ? 'role_free' : 'role_pro' ?>">
                            <?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </span>
                </div>
                <?php if($role!=='admin') : ?><a href="teacher-student-list.php" class="manage-users-btn">Zarządzaj <?php if ($role === 'free' || $role === 'pro') : ?>nauczycielami<?php endif; ?><?php if ($role === 'teacher') : ?>uczniami<?php endif; ?></a><?php endif; ?>
                <?php if ($role === 'admin') : ?>
                    <a class="admin_panel" href="admin_panel.php"><p class="panel_admin">Panel administracyjny</p></a>
                <?php endif; ?>

                <?php if ($role === 'free') : ?>
                    <a href="upgrade.php" target="_blank" class="profile_upgrade_btn">⭐ Ulepsz do Pro</a>
                <?php endif; ?>
                <?php if ($role === 'pro') : ?>
                    <a href="upgrade.php" target="_blank" class="profile_upgrade_btn">Zakończ subskrypcję</a>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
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
<script src="assets/js/profile_customization.js"></script>
</body>
</html>
