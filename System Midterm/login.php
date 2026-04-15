<?php
session_start();
require_once 'config.php';

if (isset($_POST['login'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :user");
        $stmt->execute(['user' => $_POST['username']]);
        $user_data = $stmt->fetch();

        if ($user_data && password_verify($_POST['password'], $user_data['password'])) {
            $_SESSION['user_id'] = $user_data['id'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Invalid username or password!";
        }
    } catch (PDOException $e) { 
        die("Error: " . $e->getMessage()); 
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head> 
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Task & Time Manager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            /* Light Mode Variables */
            --bg-main: #f8f4b5; 
            --coffee-dark: #4B3621;
            --coffee-medium: #6F4E37;
            --cream: #EADDCA;
            --card-bg: rgba(255, 255, 255, 0.4);
            --input-bg: white;
            --text-color: #4B3621;
        }

        /* Night Mode Overrides */
        body.night-mode {
            --bg-main: #1C1C1E;
            --coffee-dark: #EADDCA;
            --coffee-medium: #C19A6B;
            --cream: #3A3A3C;
            --card-bg: rgba(28, 28, 30, 0.8);
            --input-bg: #2C2C2E;
            --text-color: #E5E5E7;
        }

        body {
            margin: 0; padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color: var(--bg-main);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            transition: background-color 0.8s ease;
        }

        .container {
            width: 900px;
            height: 600px;
            display: flex;
            background: var(--card-bg);
            backdrop-filter: blur(15px);
            border-radius: 30px;
            border: 2px solid var(--cream);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            transition: all 0.8s ease;
        }

        .login-section {
            flex: 1;
            padding: 50px;
            color: var(--text-color);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand-logo {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 40px;
            color: var(--coffee-dark);
            letter-spacing: 1px;
        }

        h2 { font-size: 32px; margin: 0; color: var(--coffee-dark); }
        p.subtitle { color: var(--coffee-medium); margin-bottom: 30px; font-weight: 500; }

        .form-group { margin-bottom: 20px; }
        label { display: block; font-size: 12px; margin-bottom: 8px; color: var(--coffee-medium); font-weight: bold; text-transform: uppercase; }

        input {
            width: 100%;
            padding: 14px;
            background: var(--input-bg);
            border: 2px solid var(--cream);
            border-radius: 12px;
            color: var(--text-color);
            box-sizing: border-box;
            outline: none;
            font-size: 15px;
            transition: 0.3s;
        }

        input:focus { border-color: var(--coffee-medium); }

        .btn-signin {
            width: 100%;
            padding: 15px;
            background: var(--coffee-medium);
            color: white;
            border: none;
            border-radius: 25px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 20px;
        }

        .btn-signin:hover { background: var(--coffee-dark); transform: translateY(-2px); }

        .info-section {
            flex: 1;
            background: var(--coffee-dark);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            color: var(--bg-main);
            transition: all 0.8s ease;
        }

        body.night-mode .info-section {
            background: #000000;
            color: #C19A6B;
        }

        .info-section h3 { font-size: 34px; margin: 0; line-height: 1.2; }

       .floating-card {
        /* Translucent surface (blends with dark background) */
        background: rgba(255, 255, 255, 0.08); 
        
        /* Frosted glass blur effect */
        backdrop-filter: blur(20px);
        
        /* Light brown/cream colored text for readability */
        color: #EADDCA; 
        
        /* Subtle, thin cream border for definition */
        border: 1px solid rgba(224, 221, 202, 0.3);
        
        /* Card structure (keep your existing positioning) */
        padding: 20px;
        border-radius: 20px;
        width: 260px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        position: absolute;
        bottom: 40px;
        right: -20px;
    }

    /* Target the text inside the card specifically */
    .floating-card h4 {
        margin: 0 0 10px 0;
        font-size: 16px;
        font-weight: 700;
        /* Bright salmon/coral from login page redesign for accent */
        color: #FF9E9E; 
    }

    .floating-card p {
        margin: 0;
        font-size: 13px;
        line-height: 1.5;
        opacity: 0.9;
    }
    
    .floating-card { transition: 0.8s ease; }

</style>
</head>
<body>

<div class="container">
    <div class="login-section">
        <div class="brand-logo">
            <i class="fas fa-mug-hot"></i> TASK & TIME MANAGER
        </div>
        
        <h2>Welcome back</h2>
        <p class="subtitle">Please enter your account details</p>

        <?php if(isset($error)): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Username" required>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit" name="login" class="btn-signin">Sign in</button>
        </form>
        
        <p style="text-align: center; font-size: 14px; margin-top: 40px;">
            Don't have an account? <a href="register.php" style="color: var(--coffee-medium); text-decoration: none; font-weight: bold;">Register here</a>
        </p>
    </div>

    <div class="info-section">
        <div>
            <h3>Your Daily Brew of Productivity.</h3>
            <div style="font-style: italic; font-size: 16px; margin-top: 20px;">
                "Success is the sum of small tasks, repeated day in and day out. Stay caffeinated and stay focused."
            </div>
            <div style="margin-top: 20px; font-weight: 600;">
                Team CCKJ <span>Developers</span>
            </div>
        </div>

        <div style="position: absolute; bottom: 120px; right: 50px; opacity: 0.1;">
            <i class="fas fa-coffee" style="font-size: 180px;"></i>
        </div>

        <div class="floating-card">
            <h4>Ready to start?</h4>
            <p>Your tasks are waiting for you. Let's make today count!</p>
        </div>
    </div>
</div>

<script>
    function updateTheme() {
        const now = new Date();
        const hour = now.getHours();
        
        // Synced to 6 PM (18:00) until 6 AM (06:00)
        const isNight = (hour >= 18 || hour < 6);

        if (isNight) {
            document.body.classList.add('night-mode');
        } else {
            document.body.classList.remove('night-mode');
        }
    }

    updateTheme();
    setInterval(updateTheme, 60000);
</script>

</body>
</html>