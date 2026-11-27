<?php
// Author: Ignacy Aleksander Setlak

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

try {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (!isset($_SESSION["csrf_token"]) ||
                $_SESSION["csrf_token"] !== $_POST["csrf_token"] ||
                !isset($_POST['password']) ||
                !isset($_POST['confirm_password']) ||
                !isset($_POST['token'])
        )
            throw new Exception();

        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        $token = $_POST['token'];

        $message = validatePassword($password, $confirmPassword);

        if ($message == '') {
            require 'includes/connect_db.php';

            if (!isset($connection) || !$connection)
                throw new Exception();

            $row = getUserRowFromToken($connection, $token);

            if ($row) {
                $userId = $row['user_id'];

                deleteUsedToken($connection, $userId);
                updatePassword($connection, $userId, $password);
                $connection->close();

                header('Location: password_reset_succeed.php');
            } else {
                header('Location: password_reset_failed.php');
            }
            exit;
        }
    } else {
        if (!isset($_GET['token']))
            throw new Exception();
    }

} catch (Exception|mysqli_sql_exception $e) {
    header('Location: error.php');
    exit;
}

function validatePassword($password, $confirmPassword): string
{
    if ($password != $confirmPassword)
        return "Hasła nie są identyczne";

    if (!preg_match('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/', $password))
        return 'Hasło musi zawierać przynajmniej jedną cyfrę oraz jedną wielką, jak i małą literę i przynajmniej 8 znaków.';

    return '';
}

function getUserRowFromToken($connection, $token)
{
    $tokenHash = hash('sha256', $token);

    $query = $connection->prepare("
        SELECT 
            user_id 
        FROM 
            password_reset 
        WHERE 
            password_reset_token = ? AND
            password_reset_token_expires_at > UTC_TIMESTAMP()
    ");
    $query->bind_param('s', $tokenHash);
    $query->execute();
    $result = $query->get_result();
    $query->close();

    return $result->fetch_assoc();
}

function deleteUsedToken($connection, $userId): void
{
    $query = $connection->prepare("
        DELETE FROM 
            password_reset
        WHERE 
            user_id = ?
    ");
    $query->bind_param('i', $userId);
    $query->execute();
    $query->close();
}

function updatePassword($connection, $userId, $password): void
{
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $query = $connection->prepare("
    UPDATE 
        users
    SET 
        password_hash = ?
    WHERE
        user_id = ?
    ");

    $query->bind_param('si', $passwordHash, $userId);
    $query->execute();
    $query->close();
}

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="referrer" content="no-referrer">
    <title>Resetuj hasło</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="author" content="Ignacy Aleksander Setlak, Yurii Ukhman">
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
    <main>
        <div class="container_flex login_blue_flex">
        <div class="container_blue login_blue">
<h2 class="title_password">Resetuj hasło</h2>

    <p id="message" class="message_class"><?php
        if ($message != '')
            echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        ?></p>

    <form action="reset_password.php" method="post" class="reset_password_form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token'], ENT_QUOTES, 'UTF-8'); ?>">
        <div class="label_center"><label for="password">Nowe hasło</label></div><input
                    type="password"
                    name="password"
                    id="password"
                    class="password"
                    pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                    title="Hasło musi zawierać przynajmniej jedną cyfrę oraz jedną wielką, jak i małą literę i przynajmniej 8 znaków."
                    required>
        <div class="label_center"><label for="confirm_password">Potwierdź nowe hasło</label></div><input
                    type="password" name="confirm_password"
                    id="confirm_password" class="confirm_password" required>
        <div class="log_in_container"><input type="submit" value="Wyślij" class="log_in reset_submit"></div>
    </form>
        </div>
        </div>
    </main>

    <footer>
        <div class="footer_container">
        <p class="kontakt">Kontakt:</p>
        <p class="telefon">tel: +48  671 692 137</p>
        <p class="adres">Główna siedziba: Chorzowska 5 Gliwice </p>
        <a class="email" href="mailto:jakis.mail@gmail.com">email: jakis.mail@gmail.com</a>               
        <p class="copyright">Copyright © 2025-2026 | Motorola Science Cup | Team Kursanci</p>
        </div>  
    </footer>
    <script src="assets/js/validate_registration_form.js"></script>
    <script src="assets/js/profile_button.js"></script>
</body>
</html>
