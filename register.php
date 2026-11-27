<?php
// Author: Ignacy Aleksander Setlak

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require "vendor/autoload.php";
require "includes/get_base_url.php";

$config = require "includes/config.php";

use PHPMailer\PHPMailer\Exception;

function sendEmail($connection, $to, $link, $username): bool
{
    global $config;

    require 'includes/set_PHPMailer.php';
    $mail = setPHPMailer($config);

    try {
        $mail->setFrom($config['stmp_user'], 'FiszQuiz');
    } catch (Exception $e) {
        removeIfFailed($connection, $username);
        header('Location: error.php');
        exit;
    }
    try {
        $mail->addAddress($to);
    } catch (Exception $e) {
        removeIfFailed($connection, $username);
        header('Location: error.php');
        exit;
    }

    $mail->isHTML(true);
    $mail->Subject = 'FiszQuiz: Zweryfikuj swoje konto';
    $mail->Body = "<body style='margin: 0; padding: 0; width: 100% !important; background-color: #f4f4f4; font-family: Comfortaa, Arial, sans-serif;'>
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
                                            Potwierdź swój adres e-mail
                                        </h1>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='left' style='padding-bottom: 10px;'>
                                        <p style='font-family: Comfortaa, Arial, sans-serif; color: #555555; font-size: 16px; line-height: 1.6; margin: 0;'>
                                            Witaj $username,
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='center' style='padding-bottom: 30px;'>
                                        <p style='font-family: Comfortaa, Arial, sans-serif; color: #555555; font-size: 16px; line-height: 1.6; margin: 0; text-align: left;'>
                                            Dziękujemy za utworzenie konta! Aby zakończyć proces rejestracji, prosimy o potwierdzenie swojego adresu e-mail poprzez kliknięcie w poniższy przycisk.
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='center'>
                                        <table border='0' cellspacing='0' cellpadding='0'>
                                            <tr>
                                                <td align='center' style='border-radius: 8px; background-color: #719CAE !important;'>
                                                    <a href='".$link."' target='_blank' style='font-family: Comfortaa, Arial, sans-serif !important; font-size: 16px !important; font-weight: bold !important; color: #ffffff !important; text-decoration: none !important; border-radius: 8px !important; padding: 15px 30px !important; border: 1px solid #719CAE !important; display: inline-block !important;'>
                                                        Zweryfikuj konto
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
                                Otrzymałeś tę wiadomość, ponieważ zarejestrowano konto na ten adres e-mail.
                            </p>
                             <p style='font-family: Comfortaa, Arial, sans-serif; color: #888888; font-size: 12px; margin: 0; padding-top: 4px;'>
                                Jeśli to nie Ty, zignoruj tę wiadomość.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>";

    $mail->AltBody = "Zweryfikuj konto: $link";

    try {
        $mail->send();
    } catch (Exception $e) {
        removeIfFailed($connection, $username);
        header('Location: error.php');
        exit;
    }

    return true;
}

function removeIfFailed($connection, $username): void
{
    $query = $connection->prepare("DELETE FROM users WHERE username = ?");
    $query->bind_param("s", $username);
    $query->execute();
    $query->close();
}

$message = "";

try {
    require_once "includes/connect_db.php";

    if (!isset($connection) || !$connection)
        throw new Exception();

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        if (!isset($_SESSION["csrf_token"]) || $_SESSION["csrf_token"] !== $_POST["csrf_token"]) {
            throw new Exception();
        }

        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $confirm_password = trim($_POST['confirm_password']);
        $email = trim($_POST['email']);
        $role = trim($_POST['role']);

        if ($username === '' || $email === '' || $password === '' || $confirm_password === '') {
            throw new Exception();
        }

        $message = formValidation($username, $password, $confirm_password, $email);

        if ($message == "") {
            $message = tryToCreateAccount($connection, $username, $password, $email, $role);
        }

        $connection->close();
    }
} catch (Exception|mysqli_sql_exception $e) {
    header('Location: error.php');
    exit;
}

function formValidation($username, $password, $confirmPassword, $email): string
{
    if (!preg_match('/^[a-zA-Z0-9._]+$/', $username))
        return 'Niepoprawna nazwa użytkownika. Nazwa użytkownika może zawierać tylko litery, liczby, kropki (.) i podkreślenia (_). Nie może zawierać spacji.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        return "Wpisz poprawny adres e-mail.";

    if ($password != $confirmPassword)
        return "Hasła nie są identyczne";

    if (!preg_match('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}$/', $password))
        return 'Hasło musi zawierać przynajmniej jedną cyfrę oraz jedną wielką, jak i małą literę i przynajmniej 8 znaków.';
    return '';
}

function searchIfPossibleToCreateAnAccount($connection, $whatColumnToCheck, $dataToCheck)
{
    if ($whatColumnToCheck !== 'email' && $whatColumnToCheck !== 'username')
        throw new Exception();

    $query = $connection->prepare("SELECT * FROM users WHERE $whatColumnToCheck = ?");
    $query->bind_param("s", $dataToCheck);
    $query->execute();

    $result = $query->get_result();
    $query->close();

    return $result;
}

function createAccount($connection, $username, $passwordHash, $email, $role): void
{
    $query = $connection->prepare("
        INSERT INTO users
            (username, password_hash, email, verification_token, user_role_id, verification_token_expires_at)
        SELECT ?, ?, ?, ?, role_id, UTC_TIMESTAMP() + INTERVAL 1 DAY FROM roles
        WHERE role_name = ?
    ");

    $verificationToken = bin2hex(random_bytes(32));
    $verificationTokenHash = hash('sha256', $verificationToken);

    $query->bind_param("sssss", $username, $passwordHash, $email, $verificationTokenHash, $role);
    $query->execute();
    $query->close();


    $link = getBaseUrl() . "/actions/verify_account.php?token=$verificationToken";
    sendEmail($connection, $email, $link, $username);

    header("location: email_sent.php");
    exit;
}

function tryToCreateAccount($connection, $username, $password, $email, $role): string
{
    $password_hash = password_hash($password, PASSWORD_BCRYPT);

    $result = searchIfPossibleToCreateAnAccount($connection, 'username', $username);

    if ($result->num_rows != 0) {
        return "Ta nazwa użytkownika już istnieje! Spróbuj innej.";
    } else {
        $result = searchIfPossibleToCreateAnAccount($connection, 'email', $email);

        if ($result->num_rows != 0) {
            return "Ten e-mail został już użyty! Użyj innego.";
        } else {
            createAccount($connection, $username, $password_hash, $email, $role);
        }
    }
}

?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Zarejestruj się</title>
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
    <main class="register_main">
        <div class="back_container one_row">
            <div>
                <a href="login.php" class="back_return_btn"><p class="back_return_btn_text">Powrót</p></a>
            </div>
        </div>
        <div class="container_flex sing_up_blue_flex">
        <div class="container_blue sing_up_blue">
        <h2 class="title_password">Zarejestruj się</h2>
        <p id="message" class="message_class"><?php
            if ($message != '')
            echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
            ?></p>

        <form action="register.php" method="post" class="register_form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="label_center"><label for="username">Nazwa użytkownika</label></div>
            <input
                        type="text"
                        name="username"
                        id="username"
                        pattern="^[a-zA-Z0-9._]+$"
                        title="Nazwa użytkownika może zawierać tylko litery, liczby, kropki (.) i podkreślenia (_). Nie może zawierać spacji."
                        required>
            <div class="label_center"><label for="email">E-mail</label></div>
            <input type="email" name="email" id="email" class="email_reset" required>
            <div class="label_center"><label for="password">Hasło</label></div>
            <input
                        type="password"
                        name="password"
                        id="password"
                        class="password"
                        pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                        title="Hasło musi zawierać przynajmniej jedną cyfrę oraz jedną wielką, jak i małą literę i przynajmniej 8 znaków."
                        required>
            <div class="label_center"><label for="confirm_password">Potwierdź hasło</label></div>
            <input
                        type="password" name="confirm_password"
                        id="confirm_password" required>

            <div class="label_center"><label for="student">Uczeń</label></div><div class="label_center"><input type="radio" name='role' value="free" id="student" class="student" required></div>
            <div class="label_center"><label for="teacher">Nauczyciel</label></div><div class="label_center"><input type="radio" name='role' value="teacher" id="teacher" class="teacher" required></div>

            <div class="log_in_container"><input type="submit" value="Zarejestruj się" class="register"></div>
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