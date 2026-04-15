<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once 'config.php';

$message = '';

// Handle Upload
if (isset($_POST['upload_song']) && isset($_FILES['song_file'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $message = 'CSRF token validation failed.';
    } else {
        $upload = $_FILES['song_file'];
        if ($upload['error'] === UPLOAD_ERR_OK) {
            $file_ext = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
            if ($file_ext !== 'mp3') {
                $message = 'Invalid file type. Only MP3 files are allowed.';
            } else {
                if (!is_dir('music')) { mkdir('music', 0777, true); }
                
                $base_name = preg_replace('/[^A-Za-z0-9 _.-]/', '', pathinfo($upload['name'], PATHINFO_FILENAME));
                $base_name = trim($base_name) ?: 'uploaded_song';
                $dest_name = $base_name . '.' . $file_ext;
                $dest_path = 'music/' . $dest_name;
                
                $counter = 1;
                while (file_exists($dest_path)) {
                    $dest_name = $base_name . '_' . $counter . '.' . $file_ext;
                    $dest_path = 'music/' . $dest_name;
                    $counter++;
                }

                if (move_uploaded_file($upload['tmp_name'], $dest_path)) {
                    $song_title = trim($_POST['song_title'] ?? '');
                    if ($song_title === '') {
                        $song_title = pathinfo($upload['name'], PATHINFO_FILENAME);
                    }
                    $stmt = $pdo->prepare("INSERT INTO songs (user_id, file_path, title) VALUES (:uid, :file_path, :title)");
                    $stmt->execute([
                        'uid' => $_SESSION['user_id'],
                        'file_path' => $dest_path,
                        'title' => $song_title
                    ]);
                    header('Location: upload_music.php');
                    exit;
                } else {
                    $message = 'Failed to move uploaded file.';
                }
            }
        } else {
            $message = 'Upload failed with error code ' . $upload['error'] . '.';
        }
    }
}

// Handle Delete
if (isset($_GET['delete_song_id'])) {
    $delete_song_id = filter_var($_GET['delete_song_id'], FILTER_VALIDATE_INT);
    if ($delete_song_id !== false) {
        $stmt = $pdo->prepare("SELECT file_path FROM songs WHERE id = :id AND user_id = :uid");
        $stmt->execute(['id' => $delete_song_id, 'uid' => $_SESSION['user_id']]);
        $song = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($song) {
            $path = $song['file_path'];
            if (strpos($path, 'music/') === 0 && file_exists($path)) {
                @unlink($path);
            }
            $deleteStmt = $pdo->prepare("DELETE FROM songs WHERE id = :id AND user_id = :uid");
            $deleteStmt->execute(['id' => $delete_song_id, 'uid' => $_SESSION['user_id']]);
        }
    }
    header('Location: upload_music.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id, file_path, title, uploaded_at FROM songs WHERE user_id = :uid ORDER BY uploaded_at DESC");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$songs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Music</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11">
    <style>
        :root { 
            --coffee-dark: #4B3621; 
            --coffee-medium: #6F4E37; 
            --coffee-light: #C19A6B; 
            --cream: #EADDCA; 
        }

        body, .container, td, th, .info-box, input { transition: 0.8s ease; }
        
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f8f4b5; margin: 0; padding: 40px; display: flex; justify-content: center; min-height: 100vh; }
        
        .container { 
            width: 100%; 
            max-width: 900px; 
            background: #fff; 
            padding: 30px; 
            border-radius: 15px; 
            box-shadow: 0 10px 30px rgba(111, 78, 55, 0.15); 
            border: 1px solid var(--cream);
        }

        .top-bar { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            background: var(--coffee-dark); 
            padding: 20px; 
            border-radius: 12px; 
            margin-bottom: 25px; 
        }
        .top-bar h1 { margin: 0; font-size: 22px; color: #fff; }
        
        .nav-group { display: flex; gap: 10px; }
        .nav-btn { 
            text-decoration: none; 
            padding: 10px 18px; 
            border-radius: 8px; 
            font-weight: bold; 
            background: var(--coffee-medium); 
            color: white; 
            font-size: 13px;
            transition: 0.3s;
        }
        .nav-btn:hover { background: var(--coffee-light); transform: translateY(-2px); }

        .info-box { 
            background: #FAF7F2; 
            padding: 15px; 
            border-radius: 10px; 
            margin-bottom: 20px; 
            color: var(--coffee-medium); 
            border-left: 5px solid var(--coffee-light);
            font-size: 14px;
        }

        .form-section {
            background: #FAF7F2;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid var(--cream);
            margin-bottom: 30px;
        }

        .form-row { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 15px; }
        
        input[type="text"], input[type="file"] { 
            flex: 1;
            padding: 12px; 
            border-radius: 8px; 
            border: 2px solid var(--cream); 
            font-size: 14px; 
            background: #fff;
        }
        input:focus { border-color: var(--coffee-light); outline: none; }

        button { 
            background: var(--coffee-dark); 
            color: white; 
            border: none; 
            padding: 12px 25px; 
            border-radius: 8px; 
            cursor: pointer; 
            font-weight: bold; 
            transition: 0.3s;
        }
        button:hover { background: var(--coffee-medium); }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { 
            background: var(--cream); 
            color: var(--coffee-dark); 
            padding: 12px; 
            text-align: left; 
            font-size: 13px; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            border-radius: 5px;
        }
        td { padding: 15px 10px; border-bottom: 1px solid #F0E6D2; color: var(--coffee-dark); font-size: 14px; }
        
        .btn-delete { color: #A52A2A; font-weight: bold; text-decoration: none; font-size: 13px; }
        .btn-delete:hover { text-decoration: underline; }
        
        .message { 
            padding: 12px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
            font-size: 14px;
        }

        /* --- Night Mode --- */
        body.night-mode { background-color: #121212 !important; }
        body.night-mode .container { background: #1E1E1E; color: #E5E5E7; border-color: #333; }
        body.night-mode .top-bar { background: #2C1E14; border: 1px solid var(--coffee-medium); }
        body.night-mode .info-box, 
        body.night-mode .form-section { background: #262626; border-color: #3A3A3C; color: var(--cream); }
        body.night-mode input { background: #121212; color: #fff; border-color: #444; }
        body.night-mode th { background: #2C2C2E; color: var(--cream); }
        body.night-mode td { border-bottom-color: #2C2C2E; color: #E5E5E7; }
    </style>
</head>
<body>
    <div class="container">
        <div class="top-bar">
            <h1>🎵 Music Library</h1>
            <div class="nav-group">
                <a href="index.php" class="nav-btn">Back to Dashboard</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="message">⚠️ <?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="info-box">
            MP3 files uploaded here will be available in your Dashboard's music player.
        </div>

        <div class="form-section">
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-row">
                    <input type="text" name="song_title" placeholder="Give your song a title (optional)">
                </div>
                <div class="form-row">
                    <input type="file" name="song_file" accept="audio/mpeg,.mp3" required>
                    <button type="submit" name="upload_song">Upload MP3</button>
                </div>
            </form>
        </div>

        <?php if (!empty($songs)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Filename</th>
                        <th>Date Added</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($songs as $song): ?>
                        <tr>
                            <td style="font-weight:600;"><?php echo htmlspecialchars($song['title']); ?></td>
                            <td style="color:var(--coffee-light); font-size:12px;"><?php echo htmlspecialchars(basename($song['file_path'])); ?></td>
                            <td style="font-family:monospace;"><?php echo htmlspecialchars(date('M j, Y', strtotime($song['uploaded_at']))); ?></td>
                            <td><a href="?delete_song_id=<?php echo $song['id']; ?>" class="btn-delete" onclick="return confirm('Remove this song?');">Remove</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align:center; padding:40px; color:var(--coffee-light);">
                <p>No songs uploaded yet. Your playlist is empty!</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function updateNightMode() {
            const now = new Date();
            const hour = now.getHours();
            const isNight = (hour >= 18 || hour < 6);
            if (isNight) document.body.classList.add('night-mode');
            else document.body.classList.remove('night-mode');
        }
        setInterval(updateNightMode, 60000);
        updateNightMode();
    </script>
</body>
</html>