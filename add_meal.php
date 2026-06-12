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
$stmt = $pdo->prepare("SELECT u.full_name, p.current_weight, p.target_weight
                       FROM users u
                       LEFT JOIN user_profiles p ON u.id = p.user_id
                       WHERE u.id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
// Fetch all foods for dropdown
if (isset($_GET['action']) && $_GET['action'] === 'search' && isset($_GET['q'])) {
    $q = "%".$_GET['q']."%"; // allows partial match
    $stmt = $pdo->prepare("SELECT id, name, calories_per_100g FROM foods WHERE name LIKE ? ORDER BY name ASC LIMIT 10");
    $stmt->execute([$q]);
    $foods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode(['foods' => $foods]);
    exit;
}
// Handle Add Meal POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['total_calories'])) {
    $calories = floatval($_POST['total_calories']);
    $today = date('Y-m-d');
    // Insert or update daily log
    $stmt = $pdo->prepare("INSERT INTO daily_log (user_id, log_date, consumed_calories)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE consumed_calories = consumed_calories + VALUES(consumed_calories)");
    $stmt->execute([$user_id, $today, $calories]);
    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Meal</title>

<style>
    *{ box-sizing: border-box; font-family: Arial, sans-serif; }

    body {
        margin: 0;
        height: 100vh;
        background: #ffffff;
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
        width: 80px;
        height: 80px;
        background: #4caf50;
        border-radius: 50%;
        margin: 0 auto 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .avatar svg {
        width: 45px;
        height: 45px;
        fill: white;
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
    .add-meal-card {
        max-width: 500px;
        background: #f7fbf2;
        padding: 30px;
        border-radius: 15px;
    }
    .input-group {
        margin-bottom: 18px;
        position: relative;
    }
    .input-group input,
    .input-group select {
        width: 100%;
        padding: 12px 15px;
        border-radius: 10px;
        border: none;
        background: #cfe6b8;
        font-size: 15px;
        outline: none;
    }
    .search-icon {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
    }
    .food-list {
        position: absolute;
        top: 45px;
        width: 100%;
        background: #ffffff;
        border-radius: 8px;
        max-height: 150px;
        overflow-y: auto;
        z-index: 10;
    }
    .food-item {
        padding: 8px;
        cursor: pointer;
    }
    .food-item:hover {
        background: #e6f2d9;
    }
    .button-row {
        display: flex;
        justify-content: space-between;
    }
    .btn {
        width: 48%;
        padding: 12px;
        border-radius: 10px;
        border: none;
        cursor: pointer;
        font-size: 15px;
    }
    .add-btn {
        background: #2f5d1f;
        color: white;
    }
    .cancel-btn {
        background: #3f6f2f;
        color: white;
    }
</style>
</head>

<body>
<div class="dashboard">
<div class="sidebar">
    <div class="avatar">
        <svg viewBox="0 0 24 24">
            <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
        </svg>
    </div>
    <h3><?= htmlspecialchars($user['username'] ?? '') ?></h3>
    <a href="profile_setup.php">Update Profile</a><br>
    <a href="help.php?from=<?= urlencode($_SERVER['PHP_SELF']) ?>">Help?</a><br>
    <a href="dashboard.php">Back</a><br>
</div>

<div class="content">
<h2>Add Meal</h2>

<div class="add-meal-card">
<form method="post">
    <!-- Food Dropdown -->
    <div class="input-group">
        <label>Select Food</label>
        <div class="input-group">
            <input type="text" id="foodSearch" placeholder="Type food name or initials" autocomplete="off">
            <div id="foodResults" class="food-list"></div>
        </div>
    </div>

    <!-- Calories per Serving -->
    <div class="input-group">
        <label>Calories per Serving</label>
        <input type="text" id="cal_per_serving" readonly placeholder="Select a food">
    </div>

    <!-- Number of Servings -->
    <div class="input-group">
        <label>Number of Servings (grams)</label>
        <input type="number" id="servings" placeholder="Enter grams consumed" min="1" required>
    </div>

    <!-- Total Calories -->
    <div class="input-group">
        <label>Total Calories</label>
        <input type="text" id="total_display" placeholder="Total Calories" readonly>
        <input type="hidden" name="total_calories" id="total_calories">
    </div>

    <!-- Buttons -->
    <div class="button-row">
        <button type="submit" class="btn add-btn" >Add Meal</button>
        <button type="button" class="btn cancel-btn" onclick="window.location.href='dashboard.php'">Back</button>
    </div>
</form>
</div>

</div>
</div>

<script>
let caloriesPer100g = 0;

// When a food is selected
document.getElementById('foodSearch').addEventListener('input', function() {
    const query = this.value;
    if (query.length < 1) return;
    fetch(`add_meal.php?action=search&q=${encodeURIComponent(query)}`)
        .then(res => res.json())
        .then(data => {
            const results = document.getElementById('foodResults');
            results.innerHTML = '';
            results.style.display = 'block';

            data.foods.forEach(food => {
                const div = document.createElement('div');
                div.className = 'food-item';
                div.textContent = `${food.name} (${food.calories_per_100g} kcal/100g)`;
                div.onclick = () => {
                    caloriesPer100g = parseFloat(food.calories_per_100g);
                    document.getElementById('cal_per_serving').value = caloriesPer100g + " kcal / 100g";
                    document.getElementById('foodSearch').value = food.name;
                    results.style.display = 'none';
                    calculateTotal();
                };
                results.appendChild(div);
            });
        });
});
// Number of servings input
document.getElementById('servings').addEventListener('input', calculateTotal);
// Calculate total calories
function calculateTotal() {
    const grams = parseFloat(document.getElementById('servings').value);
    if (!grams || !caloriesPer100g) return;
    const total = Math.round((caloriesPer100g / 100) * grams);
    document.getElementById('total_display').value = total + " kcal";
    document.getElementById('total_calories').value = total;
}
</script>
</body>
</html>