<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";
$status = "";

// Fetch current user data including password for verification
$stmt = $pdo->prepare("SELECT username, password, profile_pix FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password_input = $_POST['current_password'];
    $new_username = $_POST['username'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify Current Password first
    if (!password_verify($current_password_input, $user['password'])) {
        $status = "error";
        $message = "Current password is incorrect!";
    } else {
        // 1. Handle Profile Picture Upload
        if (!empty($_FILES['profile_pix']['name'])) {
            $target_dir = "uploads/";
            if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

            $file_extension = pathinfo($_FILES["profile_pix"]["name"], PATHINFO_EXTENSION);
            $new_file_name = "user_" . $user_id . "_" . time() . "." . $file_extension;
            $target_file = $target_dir . $new_file_name;

            if (move_uploaded_file($_FILES["profile_pix"]["tmp_name"], $target_file)) {
                $stmt = $pdo->prepare("UPDATE users SET profile_pix = ? WHERE id = ?");
                $stmt->execute([$target_file, $user_id]);
            }
        }

        // 2. Handle Username Update
        if (!empty($new_username) && $new_username !== $user['username']) {
            $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->execute([$new_username, $user_id]);
        }

        // 3. Handle Password Update
        if (!empty($new_password)) {
            if ($new_password !== $confirm_password) {
                $status = "error";
                $message = "New passwords do not match!";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                $status = "success";
                $message = "Profile and Password updated successfully!";
            }
        }

        if ($status !== "error") {
            $status = "success";
            if (empty($message)) $message = "Profile updated successfully!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Profile</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --coffee-dark: #4B3621;
            --coffee-medium: #6F4E37;
            --coffee-light: #C19A6B;
            --cream: #EADDCA;
            --bg-body: #f8f4b5;
            --card-bg: white;
            --text-main: #4B3621;
        }

        body.night-mode {
            --bg-body: #121212;
            --card-bg: #1E1E1E;
            --text-main: #E5E5E7;
            --cream: #333;
        }

        body { 
            font-family: 'Segoe UI', Tahoma, sans-serif; 
            background: var(--bg-body); 
            display: flex; 
            justify-content: center; 
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            transition: all 0.8s ease;
        }

        .card { 
            background: var(--card-bg); 
            padding: 30px; 
            border-radius: 15px; 
            box-shadow: 0 10px 30px rgba(111, 78, 55, 0.15); 
            width: 100%;
            max-width: 450px; 
            color: var(--text-main);
            border: 1px solid var(--cream);
            transition: all 0.8s ease;
        }

        .card h2 { margin: 0 0 20px 0; color: var(--coffee-dark); text-align: center; }
        body.night-mode .card h2 { color: #fff; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .full-width { grid-column: span 2; }

        label { 
            display: block; 
            margin-top: 10px; 
            font-weight: bold; 
            font-size: 11px;
            color: var(--coffee-medium);
            text-transform: uppercase;
        }

        input { 
            width: 100%; 
            padding: 10px; 
            margin: 5px 0; 
            border: 2px solid var(--cream); 
            border-radius: 8px; 
            box-sizing: border-box; 
            background: transparent;
            color: var(--text-main);
        }
        input:focus { outline: none; border-color: var(--coffee-light); }

        .current-pw-section {
            background: rgba(193, 154, 107, 0.1);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            border: 1px dashed var(--coffee-light);
        }

        button { 
            width: 100%; 
            padding: 14px; 
            background: var(--coffee-dark); 
            color: white; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer; 
            font-weight: bold; 
            margin-top: 20px;
            transition: 0.3s;
        }
        button:hover { background: var(--coffee-medium); transform: translateY(-2px); }

        .preview-img { 
            width: 90px; height: 90px; 
            border-radius: 50%; object-fit: cover; 
            border: 3px solid var(--coffee-light); 
            display: block; margin: 0 auto 15px; 
        }

        .back-link { display: block; text-align: center; margin-top: 20px; color: var(--coffee-medium); text-decoration: none; font-size: 13px; font-weight: 600; }
    </style>
</head>
<body>

<div class="card">
    <h2>Edit Profile</h2>

    <form action="" method="POST" enctype="multipart/form-data">
        <img src="<?php echo htmlspecialchars($user['profile_pix'] ?: 'default_profile.png'); ?>" class="preview-img" alt="Profile Image">
        
        <div class="current-pw-section">
            <label for="current_password">Verify Current Password *</label>
            <input type="password" id="current_password" name="current_password" placeholder="Required to save changes" required>
        </div>

        <div class="form-grid">
            <div class="full-width">
                <label for="profile_pix">Change Photo</label>
                <input type="file" id="profile_pix" name="profile_pix" accept="image/*">
            </div>

            <div class="full-width">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            </div>

            <div>
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" placeholder="Optional">
            </div>

            <div>
                <label for="confirm_password">Confirm New</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Optional">
            </div>
        </div>

        <button type="submit">Update Account</button> 
    </form>
    
    <a href="index.php" class="back-link">← Back to Dashboard</a>
</div>

<script>
    function applyNightMode() {
        const hour = new Date().getHours();
        const isNight = (hour >= 18 || hour < 6); 
        document.body.classList.toggle('night-mode', isNight);
    }
    applyNightMode();

    <?php if($status === "success"): ?>
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: '<?php echo $message; ?>',
            timer: 2000,
            showConfirmButton: false,
            background: document.body.classList.contains('night-mode') ? '#1E1E1E' : '#fff',
            color: document.body.classList.contains('night-mode') ? '#E5E5E7' : '#4B3621'
        }).then(() => { window.location.href = "DailyTaskManager.php"; });
    <?php elseif($status === "error"): ?>
        Swal.fire({
            icon: 'error',
            title: 'Oops...',
            text: '<?php echo $message; ?>',
            background: document.body.classList.contains('night-mode') ? '#1E1E1E' : '#fff',
            color: document.body.classList.contains('night-mode') ? '#E5E5E7' : '#4B3621'
        });
    <?php endif; ?>
</script>

</body>
</html>