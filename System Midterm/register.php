<?php
$host = 'localhost'; $db = 'todo_db'; $user = 'root'; $pass = '';

if (isset($_POST['register'])) {
    // Check if passwords match
    if ($_POST['password'] !== $_POST['confirm_password']) {
        $error = "Passwords do not match!";
    } else {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
            
            // Hash the password for more secured privacy
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (:user, :pass)");
            $stmt->execute([
                'user' => $_POST['username'],
                'pass' => $hashed_password
            ]);
            
            echo "<script>alert('Account Created! You can now login.'); window.location='login.php';</script>";
        } catch (PDOException $e) {
            $error = "Username might already be taken!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register - Routine Manager</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f8f4b5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .box { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 25px rgba(111, 78, 55, 0.2); width: 350px; text-align: center; }
        h2 { color: #6F4E37; }
        input { width: 100%; padding: 12px; margin-bottom: 15px; border: 2px solid #EADDCA; border-radius: 8px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #967969; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
        button:hover { background: #6F4E37; }

        body, .box, h2, input, button { transition: 0.8s ease; }
        body.night-mode { 
            background-color: #2C2C2E; 
        }
        body.night-mode .box { 
            background: #1C1C1E; 
            color: #E5E5E7;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
            border: 1px solid #3A3A3C;
        }
        body.night-mode h2 { 
            color: #EADDCA; 
        }
        body.night-mode input { 
            background-color: #2C2C2E; 
            border-color: #3A3A3C; 
            color: white; 
        }
        body.night-mode button {
            background: #3A3A3C;
            color: #EADDCA;
        }
        body.night-mode a {
            color: #EADDCA;
        }
    </style>
</head>
<body>
    <div class="box">
        <h2>Create Account</h2>
        <?php if(isset($error)) echo "<p style='color:red'>$error</p>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            <button type="submit" name="register">Create User</button>
        </form>
        <p><a href="login.php" style="color: #6F4E37; font-size: 13px;">Already have an account? Login here</a></p>
    </div>

    <script>
    function updateTheme() {
        const now = new Date();
        const hour = now.getHours();
        const minutes = now.getMinutes();

        const isNight = (hour === 17 && minutes >= 30) || (hour > 17) || (hour < 6);

        if (isNight) {
            document.body.classList.add('night-mode');
        } else {
            document.body.classList.remove('night-mode');
        }
    }

    function checkPasswordMatch() {
        const password = document.querySelector('input[name="password"]');
        const confirmPassword = document.querySelector('input[name="confirm_password"]');
        const button = document.querySelector('button[name="register"]');
        
        if (confirmPassword.value && password.value !== confirmPassword.value) {
            confirmPassword.style.borderColor = '#dc2626'; // Red border for mismatch
            button.disabled = true;
            button.style.opacity = '0.6';
        } else {
            confirmPassword.style.borderColor = '#EADDCA'; // Reset to original
            button.disabled = false;
            button.style.opacity = '1';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const confirmPassword = document.querySelector('input[name="confirm_password"]');
        confirmPassword.addEventListener('input', checkPasswordMatch);
        
        // Also check when password changes
        const password = document.querySelector('input[name="password"]');
        password.addEventListener('input', checkPasswordMatch);
    });

    updateTheme();
    setInterval(updateTheme, 60000);
</script>
</body>
</html>