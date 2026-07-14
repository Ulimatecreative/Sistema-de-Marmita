<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    public function sendPasswordReset(string $recipient, string $name, string $resetUrl): bool
    {
        $autoload = BASE_PATH . '/vendor/autoload.php';
        if (!is_file($autoload) || MAIL_HOST === '' || MAIL_USERNAME === '' || MAIL_FROM_ADDRESS === '') return false;
        require_once $autoload;
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP(); $mail->Host = MAIL_HOST; $mail->Port = MAIL_PORT; $mail->SMTPAuth = true;
            $mail->Username = MAIL_USERNAME; $mail->Password = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet = 'UTF-8'; $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME); $mail->addAddress($recipient, $name);
            $mail->isHTML(true); $mail->Subject = 'Recuperação de senha - ' . APP_NAME;
            $mail->Body = '<p>Olá, ' . e($name) . '.</p><p>Use o link abaixo para definir uma nova senha. Ele expira em 60 minutos.</p><p><a href="' . e($resetUrl) . '">Definir nova senha</a></p>';
            $mail->AltBody = "Acesse este link para definir uma nova senha: {$resetUrl}";
            return $mail->send();
        } catch (Exception) { return false; }
    }
}
