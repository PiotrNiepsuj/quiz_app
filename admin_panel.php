<?php
// Author: Ignacy Aleksander Setlak

session_start();

try {
    if (!isset($_SESSION['id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin')
        throw new Exception('No authorization');

    require 'includes/connect_db.php';

    if (!isset($connection) || !$connection)
        throw new Exception('No connection with the database');

    if (!isset($_SESSION['csrf_token']))
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $username = $_SESSION['username'];
    $avatarPath = getAvatar($connection, $_SESSION['id']);

    $panelMessage = null;
    $panelError = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        [$panelMessage, $panelError] = handleBanAction($connection, (int)$_SESSION['id']);
    }

    $users = [];
} catch (Exception|mysqli_sql_exception $e) {
    header('Location: error.php');
    exit;
}

function getAvatar($connection, $userId): string
{
    $query = $connection->prepare("
        SELECT
            COALESCE(avatar_path, 'default_avatar.png')
        FROM users
        WHERE user_id = ?
    ");
    $query->bind_param('i', $userId);
    $query->execute();
    $result = $query->get_result();
    $query->close();

    if ($result->num_rows === 0)
        throw new Exception('No users data found');

    return $result->fetch_row()[0];
}

function handleBanAction($connection, int $adminId): array
{
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        return [null, 'Nieprawidłowy token CSRF.'];
    }

    $targetUserId = (int)($_POST['target_user_id'] ?? 0);
    $banAction = $_POST['ban_action'] ?? '';

    if ($targetUserId <= 0 || ($banAction !== 'ban' && $banAction !== 'unban')) {
        return [null, 'Nieprawidłowe dane żądania.'];
    }

    if ($targetUserId === $adminId) {
        return [null, 'Nie możesz zbanować własnego konta.'];
    }

    $isBanned = $banAction === 'ban' ? 1 : 0;

    $existsQuery = $connection->prepare('SELECT user_id FROM users WHERE user_id = ?');
    $existsQuery->bind_param('i', $targetUserId);
    $existsQuery->execute();
    $existsResult = $existsQuery->get_result();
    $existsQuery->close();

    if ($existsResult->num_rows === 0) {
        return [null, 'Nie znaleziono użytkownika.'];
    }

    $query = $connection->prepare('UPDATE users SET is_banned = ? WHERE user_id = ?');
    $query->bind_param('ii', $isBanned, $targetUserId);
    $query->execute();
    $affectedRows = $query->affected_rows;
    $query->close();

    if ($affectedRows < 1) {
        return ['Status użytkownika był już ustawiony.', null];
    }

    return [$isBanned ? 'Użytkownik został zbanowany.' : 'Ban został zdjęty.', null];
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
<body>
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

<main class="admin-main">
    <div class="back_container one_row">
            <div>
                <a href="account.php" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
    <h2 class="title_password">Panel administratora</h2>
    <div class="profile_avatar_wrapper">
        <img src="assets/uploads/avatars/<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>"
             alt="zdjęcie profilowe" id="avatar"
             class="profile_avatar">
        <button id="change-avatar" class="profile_btn"
                data-csrf-token="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">Zmień zdjęcie
        </button>
    </div>

    <p class="username_admin">
        <span class="profile_label">Nazwa użytkownika:</span>
        <span class="profile_value"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></span>
    </p>

    <?php if ($panelMessage): ?>
        <p class="banning_admin"><?= htmlspecialchars($panelMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($panelError): ?>
        <p class="error_admin"><?= htmlspecialchars($panelError, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <section class="admin-section">
        <h2 class="admin-section-title">Zarządzanie użytkownikami</h2>
        <form class="admin-search-form">
            <label for="admin-search-users" class="search_user_label">Wyszukaj użytkownika po nazwie/mailu</label>
            <div class="container_row"><input type="text"
                                              id="admin-search-users"
                                              placeholder="Szukaj po nazwie lub e-mailu"
                                              autocomplete="off">
                <button class="searchUser" type="button" onclick="performSearch()">Szukaj</button>
            </div>
        </form>

        <div id="user-search-results"></div>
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

<script src="assets/js/profile_button.js"></script>
<script src="assets/js/profile_customization.js"></script>

<script>
    const csrfToken = '<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>';
    const adminId = <?= (int)$_SESSION['id'] ?>;
    const searchInput = document.getElementById('admin-search-users');
    const resultsDiv = document.getElementById('user-search-results');

    function performSearch() {
        const query = searchInput.value.trim();
        resultsDiv.innerHTML = '<p>Szukanie...</p>';

        fetch(`actions/search_users.php?q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    resultsDiv.innerHTML = `<p class="error_search_user">${data.message || 'Błąd wyszukiwania'}</p>`;
                    return;
                }

                if (data.users.length === 0) {
                    resultsDiv.innerHTML = '<p class="error_search_user">Brak użytkowników dla podanego filtra.</p>';
                    return;
                }

                let html = `
                    <table class="user-table">
                        <thead>
                            <tr class="user-table-header-row">
                                <th class="user-table-header">ID</th>
                                <th class="user-table-header">Nazwa</th>
                                <th class="user-table-header">E-mail</th>
                                <th class="user-table-header">Rola</th>
                                <th class="user-table-header">Status</th>
                                <th class="user-table-header">Akcja</th>
                            </tr>
                        </thead>
                        <tbody>
                `;

                data.users.forEach(user => {
                    const isBanned = parseInt(user.is_banned) === 1;
                    const buttonText = isBanned ? 'Odbanuj' : 'Zbanuj';
                    const banAction = isBanned ? 'unban' : 'ban';

                    html += `
                        <tr class="user-table-row">
                            <td class="user-table-cell">${user.user_id}</td>
                            <td class="user-table-cell">${returnHighlightedText(user.username, searchInput.value)}</td>
                            <td class="user-table-cell">${returnHighlightedText(user.email, searchInput.value)}</td>
                            <td class="user-table-cell">${escapeHtml(user.role_name)}</td>
                            <td class="user-table-cell">${isBanned ? 'zbanowany' : 'aktywny'}</td>
                            <td class="user-table-cell">
                                <form method="post" action="admin_panel.php" class="ban-form">
                                    <input type="hidden" name="csrf_token" value="${csrfToken}">
                                    <input type="hidden" name="target_user_id" value="${user.user_id}">
                                    <input type="hidden" name="ban_action" value="${banAction}">
                                    <button type="submit" class="btn btn-primary">${buttonText}</button>
                                </form>
                            </td>
                        </tr>
                    `;
                });

                html += `
                        </tbody>
                    </table>
                    <p class="user-count">Znaleziono ${data.count} użytkowników</p>
                `;

                resultsDiv.innerHTML = html;
            })
            .catch(err => {
                resultsDiv.innerHTML = `<p class="error_search_user">Błąd połączenia: ${err.message}</p>`;
            });
    }

    function returnHighlightedText(text, searchedPhrase) {
        const div = document.createElement('div');
        div.innerHTML = highlight(text, searchedPhrase);
        return div.innerHTML;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function highlight(text, searchedPhrase) {
        if (!text) return '';
        if (!searchedPhrase) return escapeHtml(text);

        const lowerText = text.toLowerCase();
        const lowerSearch = searchedPhrase.toLowerCase();
        const index = lowerText.indexOf(lowerSearch);

        if (index === -1) return escapeHtml(text);

        const textToArray = escapeHtml(text).split('');

        const before = text.substring(0, index);
        const match = text.substring(index, index + searchedPhrase.length);
        const after = text.substring(index + searchedPhrase.length);

        return escapeHtml(before) +
            '<span class="search-highlight">' +
            escapeHtml(match) +
            '</span>' +
            escapeHtml(after);
    }

    document.getElementById('admin-search-users').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            performSearch();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        performSearch();
    });
</script>

</body>
</html>