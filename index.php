<!DOCTYPE html>
<html>
<head>
    <title>Calorie Mate</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body { background:#f3f7f1; }

        .top-bar {
            background:#a9c39a;
            height:60px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-style:italic;
        }

        .info-box {
            background:#dff0d5;
            padding:25px;
            border-radius:12px;
            font-size:15px;
        }

        .btn-green {
            background:#a9c39a;
            border:none;
            color:#000;
            padding:12px 40px;
            border-radius:10px;
        }

        .btn-green:hover { background:#94b183; }
    </style>
</head>

<body>

<div class="top-bar">
    <strong>Calorie mate</strong>
</div>

<div class="container mt-5">

    <h3 class="text-center mb-5">
        Your health , Your journey — Track smarter , Eat better
    </h3>

    <div class="row align-items-center">
        <!-- LEFT TEXT BOX -->
        <div class="col-md-6">
            <div class="info-box">
                Our Diet Plan App helps you stay on track by calculating
                your daily calories based on your goals.<br><br>

                It lets you add meals and automatically totals your daily
                intake, gives you a personalized calorie limit according
                to your target weight, and allows you to track your
                progress over time.
            </div>
            <a href="help.php" class="d-inline-block ms-2 text-dark">
    <i class="bi bi-question-circle"></i>
</a>
        </div>

        <!-- RIGHT IMAGE -->
        <div class="col-md-6 text-center">
            <img src="Images/the_plate_diet" class="img-fluid" style="max-width:280px;">
        </div>
    </div>

    <!-- BUTTONS -->
    <div class="row mt-5">
        <div class="col text-center">
            <p>Don’t have an account?</p>
            <a href="signup.php" class="btn btn-green">Sign up</a>
        </div>

        <div class="col text-center">
            <p>Already have an account?</p>
            <a href="login.php" class="btn btn-green">Log in</a>
        </div>
    </div>
</div>

</body>