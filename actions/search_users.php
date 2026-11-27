<?php
header('Content-Type: application/json');
session_start();

try {
    if (!isset($_SESSION['id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        throw new Exception('Unauthorized');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception('Invalid request method');
    }

    require '../includes/connect_db.php';

    if (!isset($connection) || !$connection) {
        throw new Exception('No database connection');
    }

    $searchQuery = trim((string)($_GET['q'] ?? ''));
    $search = '%' . $searchQuery . '%';
    $adminId = (int)$_SESSION['id'];

    $query = $connection->prepare('
        SELECT
            users.user_id,
            users.username,
            users.email,
            users.is_banned,
            roles.role_name
        FROM users
        INNER JOIN roles ON roles.role_id = users.user_role_id
        WHERE users.user_id <> ?
          AND (users.username LIKE ? OR users.email LIKE ?)
        ORDER BY users.user_id DESC
        LIMIT 100
    ');

    if (!$query) {
        throw new Exception('Prepare failed: ' . $connection->error);
    }

    $query->bind_param('iss', $adminId, $search, $search);
    $query->execute();
    $result = $query->get_result();

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }

    $query->close();

    echo json_encode([
        'success' => true,
        'users' => $users,
        'count' => count($users)
    ]);
    exit;

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}

