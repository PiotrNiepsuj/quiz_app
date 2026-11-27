<?php
// Author: Ignacy Aleksander Setlak

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$config = require "includes/config.php";

use PHPMailer\PHPMailer\Exception;

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        require 'includes/connect_db.php';

        if (!isset($connection) || !$connection)
            throw new Exception();

        if (!isset($_SESSION["csrf_token"]) || $_SESSION["csrf_token"] !== $_POST["csrf_token"])
            throw new Exception();

        $email = trim($_POST['email']);

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
            throw new Exception();

        $token = addTokenToUser($connection, $email);
        $connection->close();

        if ($token !== '') {
            require 'includes/get_base_url.php';

            $link = getBaseUrl() . '/reset_password.php?token=' . $token;
            sendEmail($email, $link);
        }

        header('Location: email_sent.php');
        exit;
    }
} catch (Exception|mysqli_sql_exception $e) {
    header('Location: error.php');
    exit;
}

function getUserRowFromEmail($connection, $email)
{
    $query = $connection->prepare("
        SELECT user_id FROM users WHERE email = ?
    ");
    $query->bind_param("s", $email);
    $query->execute();
    $result = $query->get_result();
    $row = $result->fetch_assoc();
    $query->close();

    return $row;
}

function deleteOldTokens($connection, $userId): void
{
    $query = $connection->prepare("
        DELETE FROM password_reset 
               WHERE user_id = ?
    ");
    $query->bind_param("i", $userId);
    $query->execute();
    $query->close();
}

function addTokenToDatabase($connection, $userId): string
{
    $query = $connection->prepare("
            INSERT INTO password_reset
                (user_id, password_reset_token, password_reset_token_expires_at)
            VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL 20 MINUTE)
        ");

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);

    $query->bind_param("is",
            $userId,
            $tokenHash
    );
    $query->execute();
    $query->close();

    return $token;
}

function addTokenToUser($connection, $email): string
{
    $row = getUserRowFromEmail($connection, $email);

    $token = '';

    if ($row) {
        $userId = $row['user_id'];
        deleteOldTokens($connection, $userId);
        $token = addTokenToDatabase($connection, $userId);
    }

    return $token;
}

function sendEmail($to, $link)
{
    global $config;

    require 'includes/set_PHPMailer.php';
    $mail = setPHPMailer($config);

    try {
        $mail->setFrom($config['stmp_user'], 'FiszQuiz');
    } catch (Exception $e) {
        header('Location: error.php');
        exit;
    }

    try {
        $mail->addAddress($to);
    } catch (Exception $e) {
        header('Location: error.php');
        exit;
    }

    $mail->isHTML(true);
    $mail->Subject = 'Zresetuj hasło';
    $mail->Body = "
    <body style='margin: 0; padding: 0; width: 100% !important; background-color: #f4f4f4; font-family: Comfortaa, Arial, sans-serif;'>
    <table width='100%' border='0' cellpadding='0' cellspacing='0' style='background-color: #f4f4f4;'>
        <tr>
            <td align='center' style='padding: 40px 20px;'>
                <table width='100%' border='0' cellpadding='0' cellspacing='0' style='max-width: 600px; background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);'>
                    <tr>
                        <td align='center' style='padding: 40px 30px;'>
                            <table width='100%' border='0' cellpadding='0' cellspacing='0'>
                                <tr>
                                    <td align='center' style='padding-bottom: 20px;'>
                                        <h1 style='font-family: Comfortaa, Arial, sans-serif; color: #11313D; font-size: 28px; font-weight: 700; margin: 0;'>
                                            Zresetuj hasło
                                        </h1>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='center' style='padding-bottom: 30px;'>
                                        <p style='font-family: Comfortaa, Arial, sans-serif; color: #555555; font-size: 16px; line-height: 1.6; margin: 0;'>
                                            Kliknij w przycisk poniżej, żeby zresetować hasło. Jeśli to nie Ty prosiłeś o zmianę hasła, zignoruj tę wiadomość.
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='center'>
                                        <table border='0' cellspacing='0' cellpadding='0'>
                                            <tr>
                                                <td align='center' style='border-radius: 8px; background-color: #719CAE;'>
                                                    <a href='$link' target='_blank' style='font-family: Comfortaa, Arial, sans-serif !important; font-size: 16px !important; font-weight: bold !important; color: #ffffff !important; text-decoration: none !important; border-radius: 8px !important; padding: 15px 30px !important; border: 1px solid #719CAE !important; display: inline-block !important;'>
                                                        Zresetuj hasło
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
                 <table width='100%' border='0' cellpadding='0' cellspacing='0' style='max-width: 600px; padding-top: 20px;'>
                    <tr>
                        <td align='center'>
                            <p style='font-family: Comfortaa, Arial, sans-serif; color: #888888; font-size: 12px; margin: 0;'>
                                Otrzymałeś tę wiadomość, ponieważ zażądano resetu hasła dla Twojego konta.
                            </p>
                            <p style='font-family: Comfortaa, Arial, sans-serif; color: #888888; font-size: 12px; margin: 0; padding-top: 4px;'>
                                &copy; 2026 FiszQuiz. Wszelkie prawa zastrzeżone.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>";

    $mail->AltBody = "Zresetuj hasło: $link";

    try {
        $mail->send();
    } catch (Exception $e) {
        header('Location: error.php');
        exit;
    }

    return true;
}

?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Ignacy Aleksander Setlak">
    <meta name="author" content="Yurii Ukhman">
    <title>FiszQuiz</title>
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
    <main class="forgot_password_main">
        <div class="back_container one_row">
            <div>
                <a href="index.php" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
        <div class="container_flex login_blue_flex">
        <div class="container_blue login_blue">
        <h2 class="title_password">Resetuj hasło</h2>

        <p class="p_reset">Wpisz e-mail przypisany do twojego konta, aby uzyskać instrukcje, jak zresetować hasło.</p>

        <form action="forgot_password.php" method="post" class="reset_form" target="_blank">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="label_center"><label for="email_reset">E-mail</label></div><input type="email" name="email" class="email_reset" id="email_reset" required>
            <div class="log_in_container"><input type="submit" value="Wyślij" class="register"></div>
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


    <!-- <a href="quiz_template/template.html">test site</a> -->
    <script src="assets/js/profile_button.js"></script>
</body>
</html>
