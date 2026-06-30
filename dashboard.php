<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: home.php");
    exit();
}

$conn = @mysqli_connect("localhost", "root", "", "xchangehours_db");
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$uid = $_SESSION['user_id'];
$delete_error = "";
$notice = "";

$is_edit_mode = false;
$edit_swap_id = 0;
$edit_partner_name = "";
$edit_subject_name = "";
$edit_transaction_type = "earn";
$edit_hours = "";
$edit_swap_date = date('Y-m-d');

if (isset($_GET['edit_id'])) {
    $edit_swap_id = intval($_GET['edit_id']);
    
    $edit_fetch = mysqli_query($conn, "
        SELECT ts.*, p.partner_name, s.subject_name 
        FROM time_swaps ts
        JOIN partners p ON ts.partner_id = p.partner_id
        JOIN subjects s ON ts.subject_id = s.subject_id
        WHERE ts.swap_id = $edit_swap_id AND ts.user_id = $uid
    ");
    
    if ($row = mysqli_fetch_assoc($edit_fetch)) {
        $is_edit_mode = true;
        $edit_partner_name   = $row['partner_name'];
        $edit_subject_name   = $row['subject_name'];
        $edit_transaction_type = $row['transaction_type'];
        $edit_hours          = $row['hours'];
        $edit_swap_date      = $row['swap_date'];
    }
}

if (isset($_POST['confirm_delete_account'])) {
    $input_username = mysqli_real_escape_string($conn, trim($_POST['delete_username']));
    $input_password = $_POST['delete_password'];

    $verify_query = mysqli_query($conn, "SELECT username, password FROM users WHERE user_id = $uid");
    $user_row = mysqli_fetch_assoc($verify_query);

    if ($user_row) {
        if ($user_row['username'] === $input_username && ($input_password === $user_row['password'] || password_verify($input_password, $user_row['password']))) {
            
            $delete_user_query = "DELETE FROM users WHERE user_id = $uid";
            if (mysqli_query($conn, $delete_user_query)) {
                session_destroy();
                header("Location: home.php?account_deleted=true");
                exit();
            }
        } else {
            $delete_error = "<div style='color: #ff4a5a; font-weight: bold; margin-top: 10px;'>⚠️ Invalid Username or Password! Account not deleted.</div>";
        }
    }
}

$user_query = mysqli_query($conn, "
    SELECT u.full_name, u.semester, uni.university_name, dep.department_name 
    FROM users u
    LEFT JOIN universities uni ON u.university_id = uni.university_id
    LEFT JOIN departments dep ON u.department_id = dep.department_id
    WHERE u.user_id = $uid
");
$user_data = mysqli_fetch_assoc($user_query);

$full_name  = $user_data['full_name'] ?? $_SESSION['full_name'];
$university = $user_data['university_name'] ?? 'Not Specified';
$department = $user_data['department_name'] ?? 'Not Specified';
$semester   = $user_data['semester'] ?? 'Not Specified';

$name_parts = explode(" ", $full_name);
$avatar = strtoupper(substr($name_parts[0], 0, 1));
if (isset($name_parts[1])) {
    $avatar .= strtoupper(substr($name_parts[1], 0, 1));
}

$balance_res = mysqli_query($conn, "SELECT * FROM v_user_balance WHERE user_id = $uid");
$balance_row = mysqli_fetch_assoc($balance_res);

$total_earned        = $balance_row['total_earned'] ?? 0;
$total_used          = $balance_row['total_used'] ?? 0;
$current_net_balance = $balance_row['net_balance'] ?? 0;

if (isset($_POST['add_swap'])) {
    $partner_name   = mysqli_real_escape_string($conn, trim($_POST['student_name']));
    $subject_name   = mysqli_real_escape_string($conn, trim($_POST['subject_taught']));
    $type           = $_POST['swap_type']; 
    $hours          = intval($_POST['hours']);
    $swap_date      = $_POST['swap_date'];
    
    $updating_id = isset($_POST['update_swap_id']) ? intval($_POST['update_swap_id']) : 0;

    if ($type == 'use' && $hours > $current_net_balance && $updating_id == 0) {
        $notice = "<div class='alert-danger'>⚠️ Insufficient credits!</div>";
    } else {
        $partner_check = mysqli_query($conn, "SELECT partner_id FROM partners WHERE partner_name = '$partner_name'");
        if (mysqli_num_rows($partner_check) > 0) {
            $partner_row = mysqli_fetch_assoc($partner_check);
            $partner_id  = $partner_row['partner_id'];
        } else {
            mysqli_query($conn, "INSERT INTO partners (partner_name) VALUES ('$partner_name')");
            $partner_id = mysqli_insert_id($conn);
        }

        $subject_check = mysqli_query($conn, "SELECT subject_id FROM subjects WHERE subject_name = '$subject_name'");
        if (mysqli_num_rows($subject_check) > 0) {
            $subject_row = mysqli_fetch_assoc($subject_check);
            $subject_id  = $subject_row['subject_id'];
        } else {
            mysqli_query($conn, "INSERT INTO subjects (subject_name) VALUES ('$subject_name')");
            $subject_id = mysqli_insert_id($conn);
        }

        if ($updating_id > 0) {
            $update_query = "UPDATE time_swaps 
                             SET partner_id = $partner_id, subject_id = $subject_id, transaction_type = '$type', hours = $hours, swap_date = '$swap_date' 
                             WHERE swap_id = $updating_id AND user_id = $uid";
            mysqli_query($conn, $update_query);
        } else {
            $insert_query = "INSERT INTO time_swaps (user_id, partner_id, subject_id, transaction_type, hours, swap_date) 
                             VALUES ($uid, $partner_id, $subject_id, '$type', $hours, '$swap_date')";
            mysqli_query($conn, $insert_query);
        }
        header("Location: dashboard.php");
        exit();
    }
}

if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    mysqli_query($conn, "DELETE FROM time_swaps WHERE swap_id = $delete_id AND user_id = $uid");
    header("Location: dashboard.php");
    exit();
}

$earned_history = mysqli_query($conn, "
    SELECT * FROM v_swap_details 
    WHERE user_id = $uid AND transaction_type = 'earn' 
    ORDER BY swap_date DESC
");

$used_history = mysqli_query($conn, "
    SELECT * FROM v_swap_details 
    WHERE user_id = $uid AND transaction_type = 'use' 
    ORDER BY swap_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - XchangeHours</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body style="background-color: #f6f4ee;">

    <nav class="navbar" style="border-bottom: 1px solid #e6e6e6; background: #fff;">
        <a href="dashboard.php" style="text-decoration: none; color: inherit;">
            <div class="nav-logo">XchangeHours<span style="font-size: 1rem; color: #25a14f;">/ Dashboard</span></div>
        </a>
        <div class="nav-links">
            <span style="font-weight: 600; margin-right: 15px;"><?php echo htmlspecialchars($full_name); ?></span>
            <a href="home.php?logout=true" class="btn-nav-signin" style="background-color: #ff4a5a;">Log Out</a>
        </div>
    </nav>

    <div class="dash-container">
        <div class="profile-card" style="position: relative; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
            <div style="display: flex; gap: 20px; align-items: center;">
                <div class="profile-avatar"><?php echo $avatar; ?></div>
                <div class="profile-details">
                    <h2><?php echo htmlspecialchars($full_name); ?></h2>
                    <p class="role">XchangeHours Member</p>
                    <div class="meta-info">
                        <span><strong>University:</strong> <?php echo htmlspecialchars($university); ?></span>
                        <span><strong>Department:</strong> <?php echo htmlspecialchars($department); ?></span>
                        <span><strong>Current Semester:</strong> <?php echo htmlspecialchars($semester); ?></span>
                    </div>
                </div>
            </div>

            <div style="text-align: right; min-width: 250px;">
                <button onclick="document.getElementById('secure-delete-box').style.display='block'; this.style.display='none';" 
                        style="background-color: #ff4a5a; color: white; padding: 8px 15px; border: none; border-radius: 5px; font-weight: bold; font-size: 0.85rem; cursor: pointer;">
                   Delete My Account
                </button>

                <div id="secure-delete-box" style="display: none; background: #fff1f2; border: 1px solid #ffa3a6; padding: 15px; border-radius: 8px; text-align: left; margin-top: 10px;">
                    <h4 style="margin: 0 0 10px 0; color: #b91c1c; font-size: 0.9rem;">Confirm Account Deletion</h4>
                    <form action="dashboard.php" method="POST" autocomplete="off">
                        <div style="margin-bottom: 8px;">
                            <input type="text" name="delete_username" required placeholder="Confirm Username" style="width: 100%; padding: 6px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; font-size: 0.8rem;">
                        </div>
                        <div style="margin-bottom: 8px;">
                            <input type="password" name="delete_password" required placeholder="Confirm Password" style="width: 100%; padding: 6px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; font-size: 0.8rem;">
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" name="confirm_delete_account" class="btn-delete" style="background-color: #b91c1c; color: white; padding: 6px 12px; border: none; border-radius: 4px; font-size: 0.8rem; font-weight: bold; cursor: pointer;" onclick="return confirm('Are you absolutely sure? Everything will be permanently wiped out!');">Verify & Delete</button>
                            <button type="button" onclick="document.getElementById('secure-delete-box').style.display='none'; style='background-color: #ccc;';" style="background-color: #6b7280; color: white; padding: 6px 12px; border: none; border-radius: 4px; font-size: 0.8rem; cursor: pointer;">Cancel</button>
                        </div>
                    </form>
                </div>
                <?php if (!empty($delete_error)) echo $delete_error; ?>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card earned">
                <h3>Total Credits Earned</h3>
                <div class="value"><?php echo $total_earned; ?> <span>Hours</span></div>
                <p>Time spent teaching others</p>
            </div>
            <div class="stat-card used">
                <h3>Total Credits Used</h3>
                <div class="value"><?php echo $total_used; ?> <span>Hours</span></div>
                <p>Time spent learning skills</p>
            </div>
            <div class="stat-card net">
                <h3>Net Wallet Balance</h3>
                <div class="value"><?php echo $current_net_balance; ?> <span>Hours</span></div>
                <p>Available balance for exchange</p>
            </div>
        </div>
       
        <div class="main-crud-grid">
            <div class="crud-box form-box">
                <h3><?php echo $is_edit_mode ? "Edit Time Swap Record" : "Log New Time Swap"; ?></h3>
                <?php if (!empty($notice)) echo $notice; ?>
                <form action="dashboard.php" method="POST" autocomplete="off">
                    
                    <?php if ($is_edit_mode): ?>
                        <input type="hidden" name="update_swap_id" value="<?php echo $edit_swap_id; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Partner / Student Name</label>
                        <input type="text" name="student_name" required placeholder="e.g., Ali Ahmed" value="<?php echo htmlspecialchars($edit_partner_name); ?>">
                    </div>
                    <div class="form-group">
                        <label>Subject / Topic Taught or Learned</label>
                        <input type="text" name="subject_taught" required placeholder="e.g., Python Basics" value="<?php echo htmlspecialchars($edit_subject_name); ?>">
                    </div>
                    <div class="form-group">
                        <label>Transaction Type</label>
                        <select name="swap_type" required>
                            <option value="earn" <?php echo $edit_transaction_type == 'earn' ? 'selected' : ''; ?>>Earn Credits (You Taught)</option>
                            <option value="use" <?php echo $edit_transaction_type == 'use' ? 'selected' : ''; ?>>Use Credits (You Learned)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Hours (Credits)</label>
                        <input type="number" name="hours" min="1" required placeholder="e.g., 2" value="<?php echo $edit_hours; ?>">
                    </div>
                    <div class="form-group">
                        <label>Swap Date</label>
                        <input type="date" name="swap_date" required value="<?php echo $edit_swap_date; ?>">
                    </div>
                    
                    <button type="submit" name="add_swap" class="btn-submit" style="<?php echo $is_edit_mode ? 'background-color: #2b6cb0;' : ''; ?>">
                        <?php echo $is_edit_mode ? "Update Record" : "Save Record"; ?>
                    </button>
                    
                    <?php if ($is_edit_mode): ?>
                        <a href="dashboard.php" style="display: block; text-align: center; margin-top: 12px; color: #666; font-size: 0.9rem; text-decoration: none; font-weight: 500;">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="tables-column">
                <div class="crud-box table-box" style="margin-bottom: 25px;">
                    <h3 style="color: #25a14f;">Teaching History (Credits Earned)</h3>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Student Name</th>
                                    <th>Subject Taught</th>
                                    <th>Credits</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($earned_history) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($earned_history)): ?>
                                        <tr>
                                            <td><?php echo date('d M, Y', strtotime($row['swap_date'])); ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['partner_name']); ?></strong></td>
                                            <td><span class="badge-subject" style="background: #e8f5e9; color: #1b5e20;"><?php echo htmlspecialchars($row['subject_name']); ?></span></td>
                                            <td class="text-success">+<?php echo $row['hours']; ?> hrs</td>
                                            <td>
                                                <a href="dashboard.php?edit_id=<?php echo $row['swap_id']; ?>" style="color: #2b6cb0; margin-right: 10px; text-decoration: none; font-weight: 600; font-size: 0.9rem;">Edit</a>
                                                <a href="dashboard.php?delete_id=<?php echo $row['swap_id']; ?>" class="btn-delete" onclick="return confirm('Delete this record?');">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" style="text-align:center; color:#999;">No teaching records found.
                                        
                                    </td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="crud-box table-box">
                    <h3 style="color: #ff4a5a;">Learning History (<?php echo htmlspecialchars($name_parts[0]); ?>'s Credits Used)</h3>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Instructor Name</th>
                                    <th>Subject Learned</th>
                                    <th>Credits Used</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($used_history) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($used_history)): ?>
                                        <tr>
                                            <td><?php echo date('d M, Y', strtotime($row['swap_date'])); ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['partner_name']); ?></strong></td>
                                            <td><span class="badge-subject" style="background: #ffebee; color: #c62828;"><?php echo htmlspecialchars($row['subject_name']); ?></span></td>
                                            <td class="text-danger">-<?php echo $row['hours']; ?> hrs</td>
                                            <td>
                                                <a href="dashboard.php?edit_id=<?php echo $row['swap_id']; ?>" style="color: #2b6cb0; margin-right: 10px; text-decoration: none; font-weight: 600; font-size: 0.9rem;">Edit</a>
                                                <a href="dashboard.php?delete_id=<?php echo $row['swap_id']; ?>" class="btn-delete" onclick="return confirm('Delete this record?');">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" style="text-align:center; color:#999;">No learning records found.<td><tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>