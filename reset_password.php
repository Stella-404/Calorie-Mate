<?php
session_start();

/* ---------- DB CONNECTION ---------- */
$pdo = new PDO("mysql:host=localhost;dbname=calorie_mate;charset=utf8", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $otp = trim($_POST['otp']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if (empty($otp) || empty($password) || empty($confirm)) {
        $message = "All fields are required.";
    } elseif ($password !== $confirm) {
        $message = "Passwords do not match.";
    } else {
        // Verify OTP
        $stmt = $pdo->prepare(
            "SELECT user_id, otp, created_at, expires_at FROM password_resets
             WHERE otp = ?"
        );
        $stmt->execute([$otp]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$reset) {
            $message = "Invalid OTP";
        }elseif (strtotime($reset['expires_at']) < time()){
            $message ="OTP expired.";
        }
        else {
            // Hash password
            $hash = password_hash($password, PASSWORD_DEFAULT);
            // Update password
            $stmt = $pdo->prepare(
                "UPDATE users SET password = ? WHERE id = ?"
            );
            $stmt->execute([$hash, $reset['user_id']]);
            // Delete OTP
            $pdo->prepare(
                "DELETE FROM password_resets WHERE user_id = ?"
            )->execute([$reset['user_id']]);

            $message = "Password reset successful. You may login now.";
            header("Location: dashboard.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Body style */
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .card-box {
            background:#f8fbf6;
            padding:30px;
            border-radius:12px;
            width:400px;
        }

        .card-box h4 {
            text-align: center;
            margin-bottom: 25px;
            color: #333;
        }
        .form-control { background:#b6cca5; border:none; }

        .form-control:focus {
            border-color: #4caf50;
            outline: none;
        }
        .btn-green { background:#a9c39a; border:none; }
        .btn-green:hover {
            background-color: #45a049;
        }
        .message {
            text-align: center;
            margin-bottom: 15px;
            color: red;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="card-box mt-5" style="width:400px;margin:auto;">
    <h4 class="text-center mb-3">Reset Password</h4>

    <?php if ($message): ?>
        <p style="color:red;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="otp" class="form-control mb-2" placeholder="Enter OTP" required>

        <input type="password" name="password" class="form-control mb-2" placeholder="New Password" required>

        <input type="password" name="confirm_password" class="form-control mb-3" placeholder="Confirm Password" required>

        <button class="btn btn-green w-100">Reset Password</button>
    </form>
</div>

</body>
</html>
