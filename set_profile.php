<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
$host = 'localhost';
$db = 'calorie_mate';
$user = 'root';
$pass = "";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection Failed: " . $e->getMessage());
}
$user_id = $_SESSION['user']['id'];
$errors = [];
$profile = [];
// Check if profile exists
$stmt = $pdo->prepare("SELECT * FROM user_profiles WHERE user_id = ?");
$stmt->execute([$user_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$age = $_POST['age'] ?? '';
$gender = $_POST['gender'] ?? 'Female';
$height = $_POST['height'] ?? '';
$current_weight = $_POST['current_weight'] ?? '';
$target_weight = $_POST['target_weight'] ?? '';
$goal = $_POST['goal'] ?? '';
$days = $_POST['days'] ?? '';
$activity_level = $_POST['activity_level'] ?? 'Low';
// Validation
if (!$age || $age < 10 || $age > 90) $errors[] = "Age must be between 10 and 90.";
if (!$current_weight) $errors[] = "Current weight is required.";
if (!$target_weight) $errors[] = "Target weight is required.";
if (!$goal) $errors[] = "Goal is required.";
if (!$days) $errors[] = "Days is required.";
// if (!$activity_level) $errors[] = "Activity level is required.";
if (empty($errors)) {
if ($profile) {
// Update profile
$stmt = $pdo->prepare("UPDATE user_profiles SET age=?, gender=?, height_cm=?, current_weight=?, target_weight=?, goal=?, days=?, activity_level=? WHERE user_id=?");
$stmt->execute([$age, $gender, $height, $current_weight, $target_weight, $goal, $days, $activity_level, $user_id]);
} else {
// Insert new profile
$stmt = $pdo->prepare("INSERT INTO user_profiles (user_id, age, gender, height_cm, current_weight, target_weight, goal, days, activity_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$user_id, $age, $gender, $height, $current_weight, $target_weight, $goal, $days, $activity_level]);
}
header("Location: dashboard.php");
exit;
}
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Profile Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f4fff0; font-family:Arial; }
        .card { background: #d1f3a7ff; width:380px; margin:50px auto; padding:25px; border-radius:8px; }
        .title { background: #648042ff; color:#fff; text-align:center; padding:8px; border-radius:6px; }
        .error { color:red; font-size:13px; }
        button{ 
            background-color: #4d6431ff; 
            color: #fff; 
            border:none; 
            width:100%; 
            padding:8px; 
            border-radius:6px; 
        }
    </style>
</head>
<body>
<div class="card">
<div class="title">Profile Setup</div>

    <form method="POST">
        <label>Age *</label><br>
        <input type="number" name="age" id="age" class="form-control" min="10" max="90" value="<?= $_POST['age'] ?? $profile['age'] ?? '' ?>">
        <div class="error"><?= $errors['age'] ?? "" ?></div>

        <label class="mt-2">Gender *</label>
        <select name="gender" class="form-select">
            <option value="Female" <?= ($_POST['gender'] ?? $profile['gender'] ?? 'Female') == 'Female' ? 'selected' : '' ?>>Female</option>
            <option value="Male" <?= ($_POST['gender'] ?? $profile['gender'] ?? '') == 'Male' ? 'selected' : '' ?>>Male</option>
        </select>
        <div class="error"><?= $errors['gender'] ?? "" ?></div>

        <label class="mt-2">Height (cm)</label>
        <input type="number" name="height" id="height" class="form-control" value="<?= $_POST['height'] ?? $profile['height_cm'] ?? '' ?>">
        <div class="error"><?= $errors['height'] ?? "" ?></div>

        <label class="mt-2">Current weight (kg) *</label>
        <input type="number" step="0.1" name="current_weight" id="current_weight" class="form-control" value="<?= $_POST['current_weight'] ?? $profile['current_weight'] ?? '' ?>">
        <div class="error"><?= $errors['current_weight'] ?? "" ?></div>

        <label class="mt-2">Target weight (kg) *</label>
        <input type="number" step="0.1" name="target_weight" id="target_weight" class="form-control" value="<?= $_POST['target_weight'] ?? $profile['target_weight'] ?? '' ?>">
        <div class="error"><?= $errors['target_weight'] ?? "" ?></div>

        <label class="mt-2">Goal *</label>
        <select name="goal" class="form-select">
            <option value="">Select</option>
            <option value="Weight Gain" <?= ($profile['goal'] ?? '')=='Weight Gain' ? 'selected' : '' ?>>Weight Gain</option>
            <option value="Weight Loss" <?= ($profile['goal'] ?? '')=='Weight Loss' ? 'selected' : '' ?>>Weight Loss</option>
            <option value="Maintain" <?= ($profile['goal'] ?? '')=='Maintain' ? 'selected' : '' ?>>Maintain</option>
        </select>
        <div class="error"><?= $errors['goal'] ?? "" ?></div>

        <label class="mt-2">Days *</label>
        <input type="number" name="days" class="form-control" value="<?= $_POST['days'] ?? $profile['days'] ?? '' ?>">
        <div class="error"><?= $errors['days'] ?? "" ?></div>

        <label class="mt-2">Activity Level</label>
        <select name="activity" class="form-select">
            <option value="Low" <?= ($profile['activity_level'] ?? 'Low')=='Low'?'selected':'' ?>>Low</option>
            <option value="Moderate" <?= ($profile['activity_level'] ?? '')=='Moderate'?'selected':'' ?>>Moderate</option>
            <option value="High" <?= ($profile['activity_level'] ?? '')=='High'?'selected':'' ?>>High</option>
        </select>

        <button type="submit" class="mt-3">Save and Continue</button>
    </form>
</div>
</body>
</html>