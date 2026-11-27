<?php
session_start();
header('Content-type: application/json');

require '../includes/connect_db.php';
require '../vendor/autoload.php';
require '../includes/get_base_url.php';
require '../includes/set_PHPMailer.php';

$config = require "../includes/config.php";

use PHPMailer\PHPMailer\Exception;

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_SESSION['id']) || !isset($_SESSION['username']))
        throw new Exception('Nie ma autoryzacji');

    if (!isset($_POST['csrfToken']) || !isset($_SESSION['csrf_token']) || $_POST['csrfToken'] !== $_SESSION['csrf_token'])
        throw new Exception('Brak autentycznego tokenu');

    if (!isset($_POST['teacherUsername']))
        throw new Exception('Brak nazwy użytkownika nauczyciela');

    if (!isset($connection) || !$connection)
        throw new Exception('Brak połączenia z bazą danych');


    $connection->begin_transaction();

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);

    assignStudentToTeacher($connection, $_POST['teacherUsername'], $_SESSION['id'], $tokenHash);

    $teacherEmail = getTeacherEmail($connection, $_POST['teacherUsername']);
    $link = getBaseUrl() . "/actions/verify_student.php?token=$rawToken";
    sendEmailToTeacher($config, $_POST['teacherUsername'], $teacherEmail, $_SESSION['username'], $link);

    $connection->commit();
    $connection->close();

    echo json_encode(['success' => true]);
    exit;

} catch (Throwable $e) {
    if (isset($connection) && $connection) {
        $connection->rollback();
        $connection->close();
    }

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    exit;
}

function assignStudentToTeacher($connection, $teacherUsername, $studentId, $tokenHash): void
{
    $query = $connection->prepare("
        INSERT INTO students_assigned_to_teachers(student_id, teacher_id, verification_token_hash, verification_token_expires_at)
        SELECT ?, user_id, ?, NOW() + INTERVAL 14 DAY
        FROM users 
        INNER JOIN roles
            ON users.user_role_id = roles.role_id
        WHERE username = ? AND role_name = 'teacher'
    ");
    $query->bind_param('sss', $studentId, $tokenHash, $teacherUsername);
    $query->execute();
    $wasAnythingAdded = $query->affected_rows !== 0;
    $query->close();

    if (!$wasAnythingAdded)
        throw new Exception("Ten nauczyciel nie istnieje");
}

function getTeacherEmail($connection, $teacherUsername): string
{
    $query = $connection->prepare("SELECT email FROM users WHERE username = ?");
    $query->bind_param('s', $teacherUsername);
    $query->execute();
    $result = $query->get_result();
    $query->close();

    if ($result->num_rows !== 1)
        throw new Exception("Ten nauczyciel nie istnieje");

    return $result->fetch_assoc()['email'];
}

function sendEmailToTeacher($config, $teacherUsername, $teacherEmail, $studentUsername, $link): void
{
    $mail = setPHPMailer($config);

    $mail->setFrom($config['stmp_user'], 'FiszQuiz');
    $mail->addAddress($teacherEmail);
    $mail->isHTML(true);
    $mail->Subject = "FiszQuiz: Potwierdź przypisanie ucznia";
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
                                        <h1 style='font-family: Comfortaa, Arial, sans-serif; color: #11313D; font-size: 26px; font-weight: 700; margin: 0;'>
                                            Potwierdź przypisanie ucznia
                                        </h1>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='left' style='padding-bottom: 20px;'>
                                        <p style='font-family: Comfortaa, Arial, sans-serif; color: #555555; font-size: 16px; line-height: 1.6; margin: 0;'>
                                            Witaj <strong>$teacherUsername</strong>,
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='left' style='padding-bottom: 30px;'>
                                        <p style='font-family: Comfortaa, Arial, sans-serif; color: #555555; font-size: 16px; line-height: 1.6; margin: 0;'>
                                            Uczeń <strong>$studentUsername</strong> wysłał prośbę o przypisanie do Twojego konta nauczyciela. Aby zaakceptować tę prośbę i umożliwić śledzenie postępów ucznia, kliknij w poniższy przycisk:
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='center'>
                                        <table border='0' cellspacing='0' cellpadding='0'>
                                            <tr>
                                                <td align='center' style='border-radius: 8px; background-color: #719CAE !important;'>
                                                    <a href='$link' target='_blank' style='font-family: Comfortaa, Arial, sans-serif !important; font-size: 16px !important; font-weight: bold !important; color: #ffffff !important; text-decoration: none !important; border-radius: 8px !important; padding: 15px 30px !important; border: 1px solid #719CAE !important; display: inline-block !important;'>
                                                        Potwierdź ucznia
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
                                Wiadomość została wygenerowana automatycznie przez system FiszQuiz.
                            </p>
                            <p style='font-family: Comfortaa, Arial, sans-serif; color: #888888; font-size: 12px; margin: 0; padding-top: 4px;'>
                                Jeśli nie rozpoznajesz tego ucznia, możesz zignorować tę wiadomość.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
    ";
    $mail->AltBody = "Aby potwierdzić przypisanie ucznia - $studentUsername do twojego konta nauczyciela - $teacherUsername użyj linku: $link";
    $mail->send();
}