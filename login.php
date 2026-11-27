<?php
session_start();
header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
require 'vendor/autoload.php';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

if(isset($_GET['action']) && $_GET['action']==="google"){
    googleLogIn();
}

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        require_once "includes/connect_db.php";

        if (!isset($_SESSION["csrf_token"]) || $_SESSION["csrf_token"] !== $_POST["csrf_token"])
            throw new Exception();

        $password = trim($_POST['password']);
        $usernameOrEmail = trim($_POST['username_or_email']);

        if (!isset($connection) || !$connection || $usernameOrEmail == "" || $password == "")
            throw new Exception();

        $whatIsIt = UsernameOrEmail($usernameOrEmail);
        $result = searchForUsersData($connection, $usernameOrEmail, $whatIsIt);
        $message = TryTologIn($connection, $result, $password);
        $connection->close();
    }
} catch (Exception|mysqli_sql_exception $e) {
    header('Location: error.php');
    exit;
}

function UsernameOrEmail($usernameOrEmail): string
{
    if (filter_var($usernameOrEmail, FILTER_VALIDATE_EMAIL))
        return 'email';
    return 'username';
}

function searchForUsersData($connection, $usernameOrEmail, $whatIsIt)
{
    if ($whatIsIt !== 'username' && $whatIsIt !== 'email')
        throw new Exception();

    $query = $connection->prepare("
        SELECT 
            password_hash, 
            user_id, 
            username, 
            verification_token_used_at, 
            role_name,
            COALESCE(avatar_path, 'default_avatar.png') AS avatar_path
        FROM users 
        INNER JOIN roles
            ON users.user_role_id = roles.role_id
        WHERE $whatIsIt = ? AND is_banned = 0");
    $query->bind_param("s", $usernameOrEmail);
    $query->execute();
    $result = $query->get_result();
    $query->close();
    return $result;
}

function TryTologIn($connection, $result, $password): string
{
    if ($result->num_rows == 0) {
        return "Niepoprawna nazwa użytkownika lub hasło.";
    }

    $row = $result->fetch_assoc();

    if ($row["verification_token_used_at"] == NULL) {
        return "Twoje konto nie zostało jeszcze aktywowane.";
    }

    $hash = $row['password_hash'];

    if (password_verify($password, $hash)) {
        logIn(
            $connection, 
            $row['user_id'], 
            $row['username'], 
            $row['role_name'], 
            $row['avatar_path']
        );
    } else {
        return "Niepoprawna nazwa użytkownika/e-mail lub hasło.";
    }
}

function logIn($connection, $userId, $username, $role, $avatarPath): void
{
    session_regenerate_id();
    $_SESSION['id'] = (int)$userId;
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $role;
    $_SESSION['avatar_path'] = $avatarPath;
    $connection->close();
    header('Location: index.php');
    exit;
}

function googleLogIn(){
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
    
    require_once "includes/connect_db.php";
    
    $data = json_decode(file_get_contents("php://input"), true);
    $token = $data['token'];

    $client = new Google\Client([
        'client_id' => '162431655845-hqo172gr49btko9bo571c1habou5r4s0.apps.googleusercontent.com'
    ]);

    $payload = $client->verifyIdToken($token);

    if (!$payload) {
        echo json_encode(["success" => false, "message" => "Nieprawidłowy token"]);
        exit;
    }

    $email = $payload['email'];
    $result = searchForUsersData($connection, $email, 'email');
    
    if ($result->num_rows == 0) {
        echo json_encode(["success" => false, "message" => "Stwórz najpierw konto"]);
        $connection->close();
        exit;
    }

    $row = $result->fetch_assoc();

    if ($row["verification_token_used_at"] == NULL) {
        echo json_encode(["success" => false, "message" => "Konto nie aktywowane"]);
        $connection->close();
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['id'] = (int)$row['user_id'];
    $_SESSION['username'] = $row['username'];
    $_SESSION['role'] = $row['role_name'];
    $_SESSION['avatar_path'] = $row['avatar_path'];
    
    $connection->close();
    echo json_encode(["success" => true]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Zaloguj się</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta name="author" content="Ignacy Aleksander Setlak, Yurii Ukhman">
    <meta name="description" content="FiszQuiz to innowacyjna platforma edukacyjna, która łączy w sobie efektywność fiszek z interaktywnością quizów.">
    <meta name="keywords" content="fiszki, quizy, nauka, edukacja">
    <meta name="robots" content="all">
    <link rel="icon" type="image/x-icon" href="assets/images/logo.ico">
    <script src="assets/js/google.js"></script>
    <script src="https://accounts.google.com/gsi/client?hl=pl"></script>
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
    <main class="login_main">
        <div class="back_container one_row">
            <div>
                <a href="index.php" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
        <div class="container_flex login_blue_flex">
        <div class="container_blue login_blue">
            <h2 class="title_password">Zaloguj się</h2>

    <?php if ($message != ''): ?>
        <p id="message" class="message_class"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form action="login.php" method="post" class="login_form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <label for="username_or_email">Nazwa użytkownika<br> lub e-mail</label>
        <input type="text" id="username_or_email" name="username_or_email" required>
        <div class="label_center"><label for="password">Hasło</label></div>
        <div id="g_id_onload"
            data-client_id="162431655845-hqo172gr49btko9bo571c1habou5r4s0.apps.googleusercontent.com"
            data-callback="handleCredentialResponse"
            data-ux_mode="popup">
        </div>
        <div class="g_id_signin"
            data-locale="pl"
            data-theme="outline"
            data-size="large">
        </div>
        <input type="password" id="password" name="password" class="password" required>
        <div class="log_in_container">
            <input type="submit" value="Zaloguj się" class="log_in">
        </div>
    </form>
        <?php require __DIR__ . '/includes/get_base_url.php'; ?>
        <p class="p_reset">Zapomniałeś hasła? <a class="reset_link" href="<?= getBaseUrl() . '/forgot_password.php' ?>">Resetuj hasło</a></p>
        <p class="p_reset">Nie masz jeszcze konta? <a class="reset_link register_link" href="<?= getBaseUrl() . '/register.php' ?>">Zarejestruj się</a></p>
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
</body>
</html>