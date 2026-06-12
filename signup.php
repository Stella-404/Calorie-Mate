<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "db.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if (!$name || !$email || !$password || !$confirm) {
        $error = "All fields are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address";
    } elseif (strlen($password) < 8 ||
        !preg_match("/[0-9]/", $password) ||
        !preg_match("/[\W]/", $password)
    ) {
        $error = "Password must contain at least 8 characters, a number and a special character";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match";
    } else {

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)"
        );

        if ($stmt === false) {
            die("Prepare error: " . $conn->error);
        }
        $stmt->bind_param("sss", $name, $email, $hashed);
if ($stmt->execute()) {
    // Fetch the inserted user's id
    $user_id = $conn->insert_id;

    // Start session
    session_start();
    $_SESSION['user'] = [
        'id' => $user_id,
        'full_name' => $name,
        'email' => $email
    ];

    header("Location: set_profile.php");
    exit;
} elseif ($conn->errno == 1062) {  // duplicate entry
    $error = "Email already registered";
} else {
    $error = "Database error: " . $conn->error;
}

    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Sign Up</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f3f7f1; }
.card-box {
    background:#f8fbf6;
    padding:30px;
    border-radius:12px;
    width:350px;
}
.input-green { background:#b6cca5; border:none; }
.btn-green { background:#a9c39a; border:none; }
</style>
</head>
<body>

<div class="d-flex justify-content-center mt-5">
<div class="card-box">

<h4 class="text-center mb-3">Sign Up</h4>

<?php if ($error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" action="">

<input name="full_name" class="form-control input-green mb-2" placeholder="Full Name" required>

<input type="email" name="email" class="form-control input-green mb-2" placeholder="Email Address" required>

<input type="password" name="password" class="form-control input-green mb-2" placeholder="Password" required>

<input type="password" name="confirm_password" class="form-control input-green mb-3" placeholder="Confirm Password" required>

<button class="btn btn-green w-100">Sign Up</button>

</form>

</div>
</div>
</body>
</html>