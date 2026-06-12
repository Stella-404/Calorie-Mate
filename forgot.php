<?php
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';
require 'PHPMailer/Exception.php';

/* ---------- DB CONNECTION ---------- */
$pdo = new PDO("mysql:host=localhost;dbname=calorie_mate;charset=utf8", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email']);
    if (empty($email)) {
        $message = "Please enter your email.";
    }
    // Check if email is valid
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address";
    }
    else {
        // Find user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            // Generate OTP
            $otp = random_int(100000, 999999);
            $created_at = date('Y-m-d H:i:s');
            $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            // Delete old OTPs
            $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")
                ->execute([$user['id']]);

            // Store OTP
            $stmt = $pdo->prepare(
                "INSERT INTO password_resets (user_id, otp, expires_at, created_at )
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$user['id'], $otp, $expires_at, $created_at]);
            /* ---------- SEND EMAIL ---------- */
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'f23ba025@ibitpu.edu.pk';       // sender email
                $mail->Password   = 'kbknfjgssgrykjqk';          // Gmail App Password
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;

                $mail->setFrom('f23ba025@ibitpu.edu.pk', 'Calorie Mate');
                $mail->addAddress($email);
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset OTP';
                $mail->Body    = "
                    <p>Your OTP for password reset is:</p>
                    <h2>$otp</h2>
                    <p>This OTP will expire in 10 minutes.</p>
                ";
                $mail->send();
                header("Location: reset_password.php");
                exit;
            } catch (Exception $e) {
                // Fail silently (do NOT show error to user)
            }
            // TEMP: show OTP for testing (REMOVE in production)
            $message = "OTP sent! (Testing OTP: $otp)";
        } else {
            $message = "If this email exists, an OTP has been sent.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Forgot Password</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    body { background:#f3f7f1; }
    .card-box {
        background:#f8fbf6;
        padding:30px;
        border-radius:12px;
        width:350px;
        margin:auto;
    }
    .btn-green { background:#a9c39a; border:none; }
</style>
</head>

<body>
<div class="card-box mt-5" style="width:400px;margin:auto;">
    <h4 class="text-center mb-3">Forgot Password</h4>

    <?php if ($message): ?>
        <p style="color:green;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="email" name="email" class="form-control mb-3" placeholder="Email Address" required>
        <button class="btn btn-green w-100">Send OTP</button>
    </form>
</div>


</html>