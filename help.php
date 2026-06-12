<?php
// Help steps stored directly in PHP
$steps = [
    "Create an account by signing up with your email and password.",

    "Log in using your registered email and password. 
     If you forget your password, click on 'Forgot Password', 
     enter your email address, and the system will verify whether you exist 
     before allowing you to update your password.",

    "Choose your weight goal according to your preference, such as 
     weight loss, weight gain, or a balanced diet.",

    "Add meals by searching for a food item and entering the quantity 
     or serving size. The system will automatically calculate calories. 
     You can also manually enter calories if needed.",

    "Monitor your daily calorie intake and track your progress 
     to stay consistent with your health goals.",

    "If you face any issues or have questions, you can contact us 
     via email at support@caloriemate.com."
];
$back_page = $_GET['from'] ?? 'index.php'; // default fallback
?>
<!DOCTYPE html>
<html>
<head>
    <title>Help - Calorie Mate</title>

    <!-- Bootstrap only for grid & buttons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f3f7f3;
            font-family: Arial, sans-serif;
        }

        .help-wrapper {
            max-width: 700px;
            margin: 60px auto;
            background: #ffffff;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 0 20px rgba(0,0,0,0.08);
        }

        .help-title {
            text-align: center;
            font-weight: 600;
            color: #4f7f4f;
        }

        .help-subtitle {
            text-align: center;
            color: #7a9a7a;
            font-size: 15px;
            margin-bottom: 35px;
        }

        .help-step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
        }

        .step-circle {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background-color: #9bbf9b;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 20px;
            flex-shrink: 0;
        }

        .step-text {
            font-size: 16px;
            color: #333;
            line-height: 1.6;
        }

        .back-btn {
            margin-top: 30px;
            text-align: center;
        }

        .btn-green {
            background-color: #9bbf9b;
            color: white;
            padding: 8px 25px;
            border-radius: 8px;
            text-decoration: none;
        }

        .btn-green:hover {
            background-color: #7ea87e;
            color: white;
        }
    </style>
</head>

<body>

<div class="help-wrapper">

    <h2 class="help-title">How Calorie Mate Works</h2>
    <p class="help-subtitle">
        Follow these simple steps to start tracking your health
    </p>

    <?php foreach ($steps as $index => $step): ?>
        <div class="help-step">
            <div class="step-circle">
                <?php echo $index + 1; ?>
            </div>
            <div class="step-text">
                <?php echo $step; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="back-btn">
        <a href="<?= htmlspecialchars($back_page) ?>" class="btn-green" >← Back</a>
    </div>

</div>

</body>
</html>