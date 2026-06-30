<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "xchangehours_db");

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: home.php");
    exit();
}

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: dashboard.php");
    exit();
}

$error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = "SELECT u.*, uni.university_name, dep.department_name 
              FROM users u
              LEFT JOIN universities uni ON u.university_id = uni.university_id
              LEFT JOIN departments dep ON u.department_id = dep.department_id
              WHERE u.username = '$username'";

    $result = mysqli_query($conn, $query);
    $user = mysqli_fetch_assoc($result);

    if ($user) {
        if (password_verify($password, $user['password']) || $password === $user['password']) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];

            $_SESSION['university'] = $user['university_name'] ?? 'Not Specified';
            $_SESSION['department'] = $user['department_name'] ?? 'Not Specified';
            $_SESSION['semester'] = $user['semester'] ?? 'Not Specified';
            $_SESSION['logged_in'] = true;

            header("Location: dashboard.php");
            exit();
        } else {
            $error_msg = "Invalid password!";
        }
    } else {
        $error_msg = "Username not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>XchangeHours</title>
    <link rel="stylesheet" href="home.css">
</head>

<body>
    <nav class="navbar">
        <a href="home.php" style="text-decoration: none; color: inherit;">
            <div class="nav-logo">XchangeHours</div>
        </a>
        <div class="nav-links">
            <a href="story.html">Our Story</a>
            <a href="signin.php" class="btn-nav-signin">Sign In/Registration</a>
        </div>
    </nav>

    <div class="medium-hero-full">
        <div class="hero-content">
            <div class="hero-left">
                <h1 class="hero-heading">Human<br>skills & ideas</h1>

                <div id="login-section" class="login-box">
                    <?php if (!empty($error_msg)): ?>
                        <div class="error-box" style="color: red; text-align: center; margin-bottom: 10px;">
                            <?php echo $error_msg; ?>
                        </div>
                    <?php endif; ?>

                    <form action="home.php" method="POST" autocomplete="off">
                        <div class="input-group">
                            <input type="text" name="username" required placeholder="Username">
                        </div>
                        <div class="input-group">
                            <input type="password" name="password" required placeholder="Password">
                        </div>
                        <button type="submit" name="login" class="btn-start-reading">Start Exchanging</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-brand">
            <div class="footer-logo">XchangeHours</div>
            <p class="footer-tagline">Empowering students to trade skills, share knowledge, and learn together
                organically.</p>
        </div>
        <div class="footer-links-group">
            <h4>Platform</h4>
            <a href="home.php">Home</a>
            <a href="#">Our Story</a>
            <a href="signin.php">Registration</a>
        </div>
        <div class="footer-links-group">
            <h4>Community</h4>
            <a href="#">Guidelines</a>
            <a href="#">FAQs</a>
            <a href="#">Support</a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?>XchangeHours. All rights reserved. Designed by Noorulain Ahmed for Peer Learning.</p>
    </div>
</footer>
</html>