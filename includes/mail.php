<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

function sendOTP($toEmail, $userName, $otp) {
    $mail = new PHPMailer(true);

    try {
        // --- Server Settings ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'saphalkarki54@gmail.com'; 
        $mail->Password   = 'zauw vwkt qkyn oprd'; // Your App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // --- Localhost SSL Fix ---
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // --- Recipients ---
        $mail->setFrom('saphalkarki54@gmail.com', 'Organic Garden Nepal');
        $mail->addAddress($toEmail);

        // --- Content ---
        $mail->isHTML(true);
        $mail->Subject = 'Account Verification Code';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; border: 1px solid #2d6a4f; padding: 20px; border-radius: 10px;'>
                <h2 style='color: #2d6a4f;'>Hello $userName,</h2>
                <p>Welcome to Organic Garden. Use the code below to verify your account:</p>
                <h1 style='background: #d8f3dc; padding: 10px; display: inline-block; letter-spacing: 5px; color: #1b4332;'>$otp</h1>
                <p>If you did not request this, please ignore this email.</p>
            </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>