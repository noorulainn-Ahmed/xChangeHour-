<?php
session_start();

$conn = @mysqli_connect("localhost", "root", "", "xchangehours_db");
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$message = "";

if (isset($_POST['register'])) {
    $full_name  = mysqli_real_escape_string($conn, trim($_POST['full_name']));
    $university = mysqli_real_escape_string($conn, trim($_POST['university']));
    $department = mysqli_real_escape_string($conn, trim($_POST['department']));
    $semester   = mysqli_real_escape_string($conn, trim($_POST['semester']));
    $username   = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password   = trim($_POST['password']);

    $check_user = mysqli_query($conn, "SELECT user_id FROM users WHERE username = '$username'");
    
    if (mysqli_num_rows($check_user) > 0) {
        $message = "<div class='alert-danger'>⚠️ Username already exists! Please try another one.</div>";
    } else {
        $uni_check = mysqli_query($conn, "SELECT university_id FROM universities WHERE university_name = '$university'");
        if (mysqli_num_rows($uni_check) > 0) {
            $uni_row = mysqli_fetch_assoc($uni_check);
            $university_id = $uni_row['university_id'];
        } else {
            mysqli_query($conn, "INSERT INTO universities (university_name) VALUES ('$university')");
            $university_id = mysqli_insert_id($conn);
        }

        $dept_check = mysqli_query($conn, "SELECT department_id FROM departments WHERE department_name = '$department' AND university_id = $university_id");
        if (mysqli_num_rows($dept_check) > 0) {
            $dept_row = mysqli_fetch_assoc($dept_check);
            $department_id = $dept_row['department_id'];
        } else {
            mysqli_query($conn, "INSERT INTO departments (department_name, university_id) VALUES ('$department', $university_id)");
            $department_id = mysqli_insert_id($conn);
        }

        $hashed_password = $password;
        
        $sql = "INSERT INTO users (username, password, full_name, university_id, department_id, semester) 
                VALUES ('$username', '$hashed_password', '$full_name', $university_id, $department_id, '$semester')";
        
        if (mysqli_query($conn, $sql)) {
            $message = "<div class='alert-success'>Registered successfully! <a href='home.php'>Click here to login</a></div>";
        } else {
            $message = "<div class='alert-danger'> Database Error: " . mysqli_error($conn) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - XchangeHours</title>
    <link rel="stylesheet" href="signin.css">
</head>
<body>

    <nav class="navbar" style="border-bottom: 1px solid #e6e6e6; background: #fff;">
        <a href="home.php" style="text-decoration: none; color: inherit;">
            <div class="nav-logo">XchangeHours<span style="font-size: 1rem; color: #25a14f;">/ Register</span></div>
        </a>
        <div class="nav-links">
            <a href="home.php" class="btn-nav-signin">Back to Login</a>
        </div>
    </nav>

    <div class="auth-container">
        <div class="crud-box form-box">
            <h3>Student Registration Form</h3>
            
            <?php echo $message; ?>

            <form action="signin.php" method="POST" autocomplete="off">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required placeholder="e.g., Noorulain Ahmed">
                </div>

                <div class="form-group">
                    <label>University</label>
                    <input type="text" name="university" required placeholder="e.g., CUST">
                </div>

                <div class="form-group">
                    <label>Department</label>
                    <input type="text" name="department" required placeholder="e.g., Computer Science">
                </div>

                <div class="form-group">
                    <label>Current Semester</label>
                    <input type="text" name="semester" required placeholder="e.g., 3rd Semester">
                </div>

                <hr class="form-divider">

                <div class="form-group">
                    <label>Set Username</label>
                    <input type="text" name="username" required placeholder="Create custom username">
                </div>
                
                <div class="form-group">
                    <label>Set Password</label>
                    <input type="password" name="password" required placeholder="Create login password">
                </div>
                
                <button type="submit" name="register" class="btn-submit">Save to Database & Register</button>
            </form>
        </div>
    </div>

</body>

<footer class="site-footer">
        <div class="footer-container">
            <div class="footer-brand">
                <div class="footer-logo">XchangeHours</div>
                <p class="footer-tagline">Empowering students to trade skills, share knowledge, and learn together organically.</p>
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
            <p>&copy; <?php echo date('Y'); ?> XchangeHours. All rights reserved. Designed by Noorulain Ahmed for Peer Learning.</p>
        </div>
    </footer>
</html>