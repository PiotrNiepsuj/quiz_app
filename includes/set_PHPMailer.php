<?php

require __DIR__ . "/../vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;

function setPHPMailer($config): PHPMailer
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = $config['stmp_host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['stmp_user'];
    $mail->Password = $config['stmp_pass'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = $config['stmp_port'];
    $mail->Timeout = 15;
    $mail->SMTPKeepAlive = false;
    $mail->CharSet = "UTF-8";
    $mail->Encoding = 'base64';

    return $mail;
}