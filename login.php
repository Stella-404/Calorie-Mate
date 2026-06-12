<?php
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    session_start();
    include "db.php";
    $error = "";

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if (!$email || !$password) {
            $error = "Please enter email and password";
        } else {
            $stmt = $conn->prepare(
                "SELECT id, full_name, password FROM users WHERE email = ?"
            );
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }

            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                $error = "Account does not exist";
            } else {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password'])) {

                    $_SESSION['user'] = [
                        'username'         => $user['username'],
                        'target_calories'  => $user['target_calories'],
                        'consumed_today'   => 0,
                        'id'        => $user['id'],
                        'current_weight'   => $user['current_weight'] ?? null,
                        'target_weight'    => $user['target_weight'] ?? null
                    ];

                    
                    // ALWAYS go to dashboard
                    header("Location: dashboard.php");
                    exit;

                } else {
                    $error = "Incorrect password";
                }
            }
        }
    }
?>
<!DOCTYPE html>
<html>
<head>
    <title>Log In</title>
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
    .input-green { background:#b6cca5; border:none; }
    .btn-green { background:#a9c39a; border:none; }
    </style>
</head>
<body>
    <div class="card-box mt-5">
    <h4 class="text-center mb-3">Log In</h4>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">

    <input type="email" name="email" class="form-control input-green mb-2"
        placeholder="Email Address" required>

    <input type="password" name="password" class="form-control input-green mb-3"
        placeholder="Password" required>

    <button class="btn btn-green w-100">Log In</button>

    </form>

    <div class="text-center mt-3">
    <a href="forgot.php">Forgot password?</a><br>
    Not a member? <a href="signup.php">Sign up</a>
    </div>

    </div>
</body>
</html>