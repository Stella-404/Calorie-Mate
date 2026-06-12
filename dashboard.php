<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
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
// Get user info
$stmt = $pdo->prepare("SELECT u.full_name, p.age, p.height_cm, p.gender, p.current_weight, p.target_weight, p.days, p.goal
                       FROM users u
                       LEFT JOIN user_profiles p ON u.id = p.user_id
                       WHERE u.id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
// Calculate total allowed calories for the day
if (!empty($user['height_cm']) && !empty($user['age']) && !empty($user['current_weight']) && !empty($user['gender'])) {
    $weight = $user['current_weight'];
    $height = $user['height_cm'] ;
    $age = $user['age'];
    $gender = $user['gender'] ?? 'female'; // default
    $activity = strtolower($user['activity'] ?? 'low'); // low, moderate, high
    $goal = strtolower($user['goal'] ?? 'loss'); // gain, loss, maintain
    // Calculate BMR
    if ($gender === 'Male') {
        $bmr = 10 * $weight + 6.25 * $height - 5 * $age + 5;
    } else {
        $bmr = 10 * $weight + 6.25 * $height - 5 * $age - 161;
    }
    // Apply activity factor
    $activity_factor = ($activity == 'low') ? 1.2 : (($activity == 'moderate') ? 1.55 : 1.725);
    $calories_needed = $bmr * $activity_factor;
    // Adjust for goal
    switch ($goal) {
        case 'loss':
            $calories = $calories_needed - 500; // weight loss
            break;
        case 'gain':
            $calories = $calories_needed + 500; // weight gain
            break;
        default:
            $calories = $calories_needed + 0; // maintain
    }
    $total_calories = round($calories);
} else {
    $total_calories = 0; 
    if (empty($user['age']) || empty($user['height_cm']) || empty($user['current_weight']) || empty($user['target_weight'])) {
        $show_profile_msg = true;
    } else {
        $show_profile_msg = false;
    }
}

$user['target_calories'] = $total_calories;
// Get today's consumed calories
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT consumed_calories FROM daily_log WHERE user_id = ? AND log_date = ?");
$stmt->execute([$user_id, $today]);
$log = $stmt->fetch(PDO::FETCH_ASSOC);
$consumed_today = $log['consumed_calories'] ?? 0;
$user['consumed_today'] = $consumed_today;
// Determine status
if ($consumed_today == 0) {
    $status = 'Ok';
} elseif ($consumed_today < $total_calories) {
    $status = 'Under';
} else {
    $status = 'Over';
}
// Progress calculation
$current = $user['current_weight'] ?? 0;
$target = $user['target_weight'] ?? 0;
$progress = 0;
if ($target != $current) {
    $current = $user['current_weight'];
    $target = $user['target_weight'];
    if ($current < $target) { 
        $progress = round((($current) / $target) * 100); //weight gain goal
    } else {
        $progress = round((($target) / $current) * 100); //weight loss goal
    }
    $progress = max(0, min(100, $progress)); //keeping between 0 and 100
} else {
    $progress = 100;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
<style>
    *{ box-sizing: border-box; }
    body {
        margin: 0;
        font-family: Arial, sans-serif;
        background: #ffffff;
        height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .dashboard {
        width: 95%;
        max-width: 1000px;
        height: 90vh;
        background: #dff2c8;
        display: flex;
        border-radius: 12px;
        overflow: hidden;
    }
    .sidebar {
        width: 30%;
        background: #b6cfa1;
        padding: 25px;
        text-align: center;
    }
    .avatar {
        width: 90px;
        height: 90px;
        background: #4caf50;
        border-radius: 50%;
        margin: 0 auto 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .avatar svg {
        width: 50px;
        height: 50px;
        fill: #ffffff;
    }
    .sidebar h3 {
        margin: 10px 0 25px;
        color: #2f4f2f;
    }

    .sidebar a {
        display: inline-block;
        margin: 10px 0;
        padding: 8px 18px;
        color: #2f4f2f;
        text-decoration: none;
        font-size: 14px;
        border-radius: 20px;
    }

    .sidebar a:hover {
        background: #ecffd9;
    }

    .content {
        width: 70%;
        padding: 30px;
    }

    .content h2 {
        margin-bottom: 20px;
        color: #2f4f2f;
    }

    .card {
        background: #ecffd9;
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 20px;
    }
    .card h4 {
        margin-bottom: 15px;
        color: #2f4f2f;
    }

    .stat-row {
        display: flex;
        justify-content: space-between;
        font-size: 15px;
        margin: 8px 0;
    }

    .progress-bar {
        width: 100%;
        height: 18px;
        background: #cfe6b8;
        border-radius: 10px;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        width: <?= $progress ?>%;
        background: #4caf50;
    }
    .progress-text {
        margin-top: 6px;
        font-size: 14px;
        text-align: right;
    }
    .profile-info {
    text-align: left;
    font-size: 14px;
    opacity: 0.9;
    margin-bottom: 10px;
    }
    .profile-info p {
        margin: 6px 0;
        color: #254625ff;
    }
    .profile-info p strong{
        color: #254625ff;
    }
    .profile-warning {
        font-size: 13px;
        color: #ff6b6b;
    }
    </style>
</head>
<body>
    <div class="dashboard">
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="avatar">
            <svg viewBox="0 0 24 24" width="50" height="50">
                <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
            </svg>
        </div>

        <?php if (!empty($user)): ?>
            <div class="profile-info">
                <h3><?= htmlspecialchars($user['full_name']) ?></h3>
                <p><strong>Age:</strong> <?= htmlspecialchars($user['age']) ?></p>
                <p><strong>Gender:</strong> <?= htmlspecialchars($user['gender']) ?></p>
                <p><strong>Goal:</strong> <?= htmlspecialchars($user['goal']) ?></p>
                <p>
                    <strong>Weight:</strong>
                    <?= htmlspecialchars($user['current_weight']) ?> →
                    <?= htmlspecialchars($user['target_weight']) ?> kg
                </p>
            </div>
        <?php else: ?>
            <p class="profile-warning">Profile not completed</p>
        <?php endif; ?>
        <hr>

        <a href="set_profile.php">Update Profile</a><br>
        <a href="add_meal.php">Add Meal</a><br>
        <a href="index.php">Log Out</a><br>
        <!-- <a href="help.php">Help?</a> -->
        <a href="help.php?from=<?= urlencode($_SERVER['PHP_SELF']) ?>">Help?</a>
    </div>

    <!-- CONTENT -->
    <div class="content">
    <h2>Dashboard</h2>

    <div class="card">
        <h4>Daily Statistics</h4>
        <div class="stat-row">
            <span>Total Calories</span>
            <span><?= $user['target_calories'] ?></span>
        </div>
        <div class="stat-row">
            <span>Consumed Today</span>
            <span><?= $user['consumed_today'] ?></span>
        </div>
        <div class="stat-row">
            <span>Status</span>
            <span><?= $status ?></span>
        </div>
    </div>

    <div class="card">
        <h4>Progress</h4>
        <div class="stat-row">
            <span>Current Weight</span>
            <span><?= $user['current_weight'] ?> kg</span>
        </div>
        <div class="stat-row">
            <span>Target Weight</span>
            <span><?= $user['target_weight'] ?> kg</span>
        </div>
        <div class="progress-bar">
            <div class="progress-fill"></div>
        </div>
        <div class="progress-text"><?= $progress ?>%</div>
    </div>
    </div>
    </div>
</body>
</html>