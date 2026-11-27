<?php
header('Content-Type: application/json');
session_start();

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_SESSION['id']) ||
            !isset($_SESSION['csrf_token']) ||
            $_SESSION['csrf_token'] !== $_POST['csrf_token'] ||
            !isset($_FILES['avatar'])
        )
            throw new Exception('Brak autoryzacji');

        include '../includes/connect_db.php';

        if (!isset($connection) || !$connection)
            throw new Exception('No connection with the database!');

        $avatar = $_FILES['avatar'];

        $maxSize = 2 * 1024 * 1024;

        if ($avatar['size'] > $maxSize) {
            throw new Exception();
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($avatar['tmp_name']);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowed[$mimeType]))
            throw new Exception('Zły typ pliku');

        $type = $allowed[$mimeType];
        $filename = bin2hex(random_bytes(16)) . '.' . $type;

        $uploadDir = __DIR__ . '/../assets/uploads/avatars';

        $targetPath = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($avatar['tmp_name'], $targetPath)) {
            throw new Exception('Nie udało się zapisać pliku');
        }

        $oldAvatar = getOldAvatarPath($connection, $_SESSION['id']);
        if ($oldAvatar !== null)
            deleteOldAvatar($oldAvatar);

        changeAvatarPath($connection, $filename);

        echo json_encode([
            'success' => true,
            'message' => 'Upload OK',
            'path' => 'assets/uploads/avatars/' . $filename
        ]);
        exit;
    }
} catch (Exception|mysqli_sql_exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}

function getOldAvatarPath($connection, $userId)
{
    $query = $connection->prepare('SELECT avatar_path FROM users WHERE user_id = ?');
    $query->bind_param('i', $userId);
    $query->execute();
    $result = $query->get_result();
    $row = $result->fetch_row();
    $query->close();

    return $row[0];
}

function deleteOldAvatar($avatarName): void
{
    $filePath = __DIR__ . "/../assets/uploads/avatars/" . $avatarName;
    if (file_exists($filePath))
        unlink($filePath);
}

function changeAvatarPath($connection, $avatarName): void
{
    $query = $connection->prepare("
        UPDATE users 
        SET avatar_path = ? 
        WHERE user_id = ?
    ");
    $query->bind_param('si', $avatarName, $_SESSION['id']);
    $query->execute();
    $query->close();
}
