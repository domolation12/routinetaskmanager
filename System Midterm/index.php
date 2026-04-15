<?php
session_start();

// login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once 'config.php';

// --- Fetch User Profile Data ---
$user_stmt = $pdo->prepare("SELECT profile_pix, username FROM users WHERE id = :id");
$user_stmt->execute(['id' => $_SESSION['user_id']]);
$user_info = $user_stmt->fetch();
$profile_img = !empty($user_info['profile_pix']) ? $user_info['profile_pix'] : 'uploads/default_user.png';

// Fetch Playlist
$playlist = [];
$stmt = $pdo->prepare("SELECT id, file_path, title FROM songs WHERE user_id = :uid ORDER BY uploaded_at DESC");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$songs = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($songs as $song) {
    if (file_exists($song['file_path'])) {
        $playlist[] = ['src' => $song['file_path'], 'title' => $song['title']];
    }
}

// Logo Rotation Logic
$logos = [
    'logo/logo.png', 'logo/logo1.png', 'logo/logo2.png', 'logo/logo3.png',
    'logo/logo4.png', 'logo/logo5.png', 'logo/logo6.png', 'logo/logo7.png',
    'logo/logo8.png', 'logo/logo9.gif', 'logo/logo10.gif', 'logo/logo11.gif',
    'logo/logo12.gif', 'logo/logo13.gif', 'logo/logo14.gif', 'logo/logo15.gif',
    'logo/logo16.gif', 'logo/logo17.gif', 'logo/logo18.gif', 'logo/logo19.gif', 'logo/logo20.gif'
];

if (!isset($_SESSION['logo_index'])) {
    $_SESSION['logo_index'] = 0;
} else {
    $_SESSION['logo_index']++;
    if ($_SESSION['logo_index'] >= count($logos)) { $_SESSION['logo_index'] = 0; }
}
$random_logo = $logos[$_SESSION['logo_index']];

// CREATE task
if (isset($_POST['add_task']) && !empty($_POST['task_name'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) { die('CSRF failed'); }
    $stmt = $pdo->prepare("INSERT INTO tasks (task_name, section, deadline, is_permanent, user_id) VALUES (:name, :section, :deadline, :perm, :uid)");
    $stmt->execute([
        'name' => $_POST['task_name'], 'section' => $_POST['section'], 
        'deadline' => !empty($_POST['deadline']) ? $_POST['deadline'] : null,
        'perm' => isset($_POST['is_permanent']) ? 1 : 0, 'uid' => $_SESSION['user_id']
    ]);
    header("Location: " . $_SERVER['PHP_SELF']); exit;
}

// UPDATE status
if (isset($_GET['toggle_id'])) {
    $stmt = $pdo->prepare("UPDATE tasks SET status = (CASE WHEN status = 'Pending' THEN 'Done' ELSE 'Pending' END) WHERE id = :id AND user_id = :uid");
    $stmt->execute(['id' => $_GET['toggle_id'], 'uid' => $_SESSION['user_id']]);
    header("Location: " . $_SERVER['PHP_SELF']); exit;
}

// DELETE task
if (isset($_GET['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = :id AND user_id = :uid");
    $stmt->execute(['id' => $_GET['delete_id'], 'uid' => $_SESSION['user_id']]);
    header("Location: " . $_SERVER['PHP_SELF']); exit;
}

// READ and Organize tasks
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = :uid ORDER BY is_permanent DESC, deadline ASC, time_created DESC");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$all_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sections = ['Morning' => [], 'Afternoon' => [], 'Evening' => [], 'Upcoming' => []];
$countable_tasks = 0; $done_tasks = 0;
$hour = (int)date('H'); 
$current_phase = ($hour < 12) ? 'Morning' : (($hour < 18) ? 'Afternoon' : 'Evening');

foreach ($all_tasks as $task) {
    $sections[$task['section']][] = $task;
    if ($task['section'] !== 'Upcoming') {
        $countable_tasks++;
        if ($task['status'] === 'Done') $done_tasks++;
    }
}
$progress_percent = ($countable_tasks > 0) ? round(($done_tasks / $countable_tasks) * 100) : 0;

// Quotes Logic
$quotes = [
    "Focus on being productive instead of busy.💪 — Tim Ferriss",
    "Yesterday is history, tomorrow is a mystery, but today is a gift. — Master Oogway",
    "If coding is your power, what are you without it?☝️🤓 — Socratic Dev",
    "*Drinks expired pocari* 🤮 F*CK!. — Carl Cedric Zubista",
    "Okay na to.👌 — Carl Ian Quilala",
    "Wala na akong 'No choice' eh.🥺 — Kieth Arliegh Nobleza",
    "Consistency is the key to mastery.📖 — Unknown",
    "Kaunting lambing lang yan.😚 — John Vincent Gregorio",
    "Small progress is still progress. Keep pushing.🤗 — Dev Mood",
    "Bachelor of Science in Information Technology Major in Yearning.😘 — Claire Cancino",
    "if there's a hole, there's a goal.⚽️ — Vince Alipit",
    "paano na mga alaala natin? mga panahong masaya pa tayo, bakit ang daming error.😿 — Mardecrey Bacalla"
];
shuffle($quotes);
$left_quotes = array_slice($quotes, 0, 3);
$right_quotes = array_slice($quotes, 3, 3);

function parseQuote($quote_string) {
    $parts = explode(' — ', $quote_string, 2);
    return (count($parts) === 2) ? $parts : [$quote_string, 'Unknown'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head> 
    <meta charset="UTF-8">
    <title>Task Manager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { 
            --coffee-dark: #4B3621; 
            --coffee-medium: #6F4E37; 
            --coffee-light: #C19A6B; 
            --cream: #EADDCA; 
            /* Synced Status Colors */
            --status-done-bg: #D1E7DD;
            --status-done-text: #0F5132;
            --status-pending-bg: #FFF3CD;
            --status-pending-text: #856404;
        }

        body, .container, .main-title h1, .section-header, td, .add-form, input, select { transition: 0.8s ease; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f8f4b5; display: flex; justify-content: center; padding: 40px; margin: 0; min-height: 100vh; }
        
        .top-left-logo { position: fixed; top: 30px; left: 30px; z-index: 1000; }
        .top-left-logo img { width: 140px; height: 140px; object-fit: cover; border-radius: 20px; border: 5px solid var(--coffee-dark); background: #fff; box-shadow: 0 8px 20px rgba(0,0,0,0.2); }

        .top-right-actions { position: fixed; top: 20px; right: 20px; z-index: 1000; display: flex; flex-direction: column; gap: 10px; align-items: flex-end; }
        .nav-btn { padding: 10px 18px; text-decoration: none; font-weight: bold; border-radius: 8px; font-size: 13px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); transition: 0.3s; width: 130px; text-align: center; display: block; color: white; }
        .btn-history { background: var(--coffee-light); }
        .btn-settings { background: var(--coffee-medium); }
        .btn-profile { background: #967969; }
        .btn-logout { background: #A52A2A; border: none; cursor: pointer; }

        .container { width: 100%; max-width: 900px; background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(111, 78, 55, 0.15); position: relative; z-index: 10; border: 1px solid var(--cream); }
        
        .user-profile-card-inside { 
            display: flex; align-items: center; gap: 12px; 
            background: rgba(255, 255, 255, 0.05); 
            backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px);
            padding: 8px 20px; border-radius: 50px; 
            border: 1px solid rgba(193, 154, 107, 0.3); 
            width: fit-content; margin-bottom: 20px; text-decoration: none; 
            transition: all 0.5s ease;
        }
        .user-profile-card-inside:hover { background: rgba(255, 255, 255, 0.1); transform: translateY(-2px); border-color: var(--coffee-light); }
        .profile-pic-container img { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid var(--coffee-light); }
        
        .main-title h1 { background: var(--coffee-dark); color: #fff; padding: 15px; border-radius: 10px; text-align: center; font-size: 24px; }
        .progress-container { background: var(--cream); height: 12px; border-radius: 10px; overflow: hidden; margin: 10px 0; border: 1px solid var(--coffee-light); }
        .progress-fill { background: var(--coffee-medium); height: 100%; transition: 0.6s; }
        
        .add-form { background: #FAF7F2; padding: 20px; border-radius: 12px; margin-bottom: 25px; border: 1px solid var(--cream); }
        .form-row { display: flex; gap: 10px; margin-bottom: 10px; flex-wrap: wrap; }
        input[type="text"], select { padding: 12px; border: 2px solid var(--cream); border-radius: 8px; flex: 1; background: #fff; }

        .quote-sidebar { position: fixed; top: 50%; transform: translateY(-50%); width: 220px; z-index: 1; pointer-events: none; }
        .quote-left { left: 40px; border-left: 3px solid var(--cream); padding-left: 15px; } 
        .quote-right { right: 40px; text-align: right; border-right: 3px solid var(--cream); padding-right: 15px; }
        .quote-item { font-style: italic; color: var(--coffee-medium); font-size: 14px; margin-bottom: 25px; }
        .quote-author { display: block; font-weight: bold; font-size: 11px; color: var(--coffee-dark); margin-top: 5px; }

        .section-header { background: var(--cream); color: var(--coffee-dark); padding: 12px; border-radius: 8px; margin-top: 25px; font-weight: bold; font-size: 13px; border-left: 5px solid var(--coffee-medium); }
        .active-phase { background: var(--coffee-medium); color: white; border-left-color: var(--coffee-light); }
        
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td { padding: 15px; border-bottom: 1px solid #F0E6D2; color: var(--coffee-dark); vertical-align: middle; word-wrap: break-word; }
        .done { text-decoration: line-through; color: #aaa; opacity: 0.6; }

        .text-center { text-align: center; }

        /* SYNCED BADGES - Adjusted for Center-Left alignment */
        .status-badge { 
            display: inline-block; 
            padding: 5px 12px; 
            border-radius: 20px; 
            font-size: 10px; 
            font-weight: bold; 
            text-transform: uppercase; 
            min-width: 75px; 
            text-align: center;
        }
        .status-pending { 
            background: var(--status-pending-bg); 
            color: var(--status-pending-text); 
            border: 1px solid #FFEEBA; 
        }
        .status-done { 
            background: var(--status-done-bg); 
            color: var(--status-done-text); 
            border: 1px solid #BADBCC; 
        }

        .btn-update-pill { 
            background: var(--coffee-medium); 
            color: white; 
            padding: 6px 15px; 
            border-radius: 20px; 
            text-decoration: none; 
            font-size: 11px; 
            font-weight: bold; 
            display: inline-block; 
            transition: 0.3s;
        }
        .btn-update-pill:hover { background: var(--coffee-dark); }
        
        .music-player-bar { background: #362819; color: #fff; padding: 15px; border-radius: 12px; margin-top: 15px; border: 1px solid var(--coffee-medium); }
        #musicSeeker { width: 100%; accent-color: var(--coffee-light); cursor: pointer; }
        
        body.night-mode { background-color: #121212 !important; }
        body.night-mode .container { background: #1E1E1E; color: white; border-color: #333; }
        body.night-mode td { border-bottom-color: #2C2C2E; color: #E5E5E7; }
        body.night-mode .section-header { background: #2C2C2E; color: var(--cream); }
        /* Night mode specific badge adjustments */
        body.night-mode .status-done { background: #1b4332; color: #d1e7dd; border-color: #2d6a4f; }
        body.night-mode .status-pending { background: #533e0d; color: #fff3cd; border-color: #725114; }

        /* Center-Left Nudge for Empty State and Badges */
        .align-center-left {
            text-align: center;
            padding-right: 10%; /* Nudges content toward the left side of the center line */
        }
    </style>
</head>
<body>

<div class="top-left-logo"><img src="<?php echo $random_logo; ?>" alt="Logo"></div>

<div class="top-right-actions">
    <a href="History.php" class="nav-btn btn-history">View History</a>
    <a href="upload_music.php" class="nav-btn btn-settings">Upload Music</a>
    <a href="update_profile.php" class="nav-btn btn-profile">Settings</a>
    <a href="#" class="nav-btn btn-logout" onclick="confirmLogout(event)">Logout</a>
</div>

<audio id="bgMusic"><source id="musicSource" src="<?php echo $playlist[0]['src'] ?? ''; ?>"></audio>

<div class="quote-sidebar quote-left">
    <?php foreach ($left_quotes as $q): list($txt, $auth) = parseQuote($q); ?>
        <div class="quote-item">"<?php echo htmlspecialchars($txt); ?>" <span class="quote-author">— <?php echo htmlspecialchars($auth); ?></span></div>
    <?php endforeach; ?>
</div>

<div class="quote-sidebar quote-right">
    <?php foreach ($right_quotes as $q): list($txt, $auth) = parseQuote($q); ?>
        <div class="quote-item">"<?php echo htmlspecialchars($txt); ?>" <span class="quote-author">— <?php echo htmlspecialchars($auth); ?></span></div>
    <?php endforeach; ?>
</div>

<div class="container">
    <a href="update_profile.php" class="user-profile-card-inside">
        <div class="profile-pic-container"><img src="<?php echo htmlspecialchars($profile_img); ?>"></div>
        <div class="profile-info-text">
            <span style="font-size:10px; color:var(--coffee-light);">Welcome,</span><br>
            <b style="color:var(--cream);"><?php echo htmlspecialchars($user_info['username']); ?></b>
        </div>
    </a>

    <header>
        <div class="main-title"><h1><i class="fas fa-mug-hot"></i>TASK & TIME MANAGER</h1><div id="live-clock" style="text-align:center; font-weight:bold; color:var(--coffee-medium); margin-top:10px;"></div></div>
        <div style="text-align:right; margin-top:15px;">
            <span style="font-size:12px; font-weight:bold; color:var(--coffee-medium);"><?php echo $progress_percent; ?>% Progress</span>
            <div class="progress-container"><div class="progress-fill" style="width:<?php echo $progress_percent; ?>%"></div></div>
        </div>
        
        <div class="music-player-bar">
            <div id="songTitle" style="text-align:center; font-size:14px; color:var(--cream); font-weight:bold; margin-bottom:10px;">Now Playing: <?php echo htmlspecialchars($playlist[0]['title'] ?? 'No song'); ?></div>
            <div style="display:flex; justify-content:center; gap:20px; align-items:center;">
                <button onclick="prevSong()" style="background:none; border:none; color:white; cursor:pointer; font-size:20px;">⏮</button>
                <button id="playBtn" onclick="toggleMusic()" style="background:none; border:none; color:white; cursor:pointer; font-size:30px;">▶</button>
                <button onclick="nextSong()" style="background:none; border:none; color:white; cursor:pointer; font-size:20px;">⏭</button>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:11px; color:var(--cream); margin-top:10px; padding:0 5px;">
                <span id="currentTime">0:00</span>
                <span id="durationTime">0:00</span>
            </div>
            <input type="range" id="musicSeeker" min="0" max="100" value="0" oninput="seekAudio()">
        </div>
    </header>

    <div class="add-form" style="margin-top:20px;">
        <h3 style="margin-top:0; color:var(--coffee-medium);">🎵 Library</h3>
        <div style="max-height: 150px; overflow-y: auto;">
            <table style="font-size: 13px;">
                <colgroup><col style="width: 70%;"><col style="width: 30%;"></colgroup>
                <?php foreach ($songs as $index => $song): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($song['title']); ?></td>
                        <td style="text-align:right;"><button onclick="playSongAtIndex(<?php echo $index; ?>)" style="background:var(--coffee-medium); color:white; border:none; padding:5px 10px; border-radius:4px; cursor:pointer;">Play</button></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="add-form">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="form-row">
                <input type="text" name="task_name" placeholder="Ano eon ing mga ueobrahon?" required>
                <select name="section">
                    <option value="Morning">🌅 Morning</option>
                    <option value="Afternoon">☀️ Afternoon</option>
                    <option value="Evening">🌙 Evening</option>
                    <option value="Upcoming">📂 In Advance</option>
                </select>
            </div>
            <div class="form-row">
                <input type="text" id="date-picker" name="deadline" placeholder="Set Deadline (Optional)">
                <label style="display:flex; align-items:center; gap:5px; font-weight:bold; color:var(--coffee-medium); font-size:13px;"><input type="checkbox" name="is_permanent"> Permanent?</label>
                <button type="submit" name="add_task" style="background:var(--coffee-dark); color:white; border:none; padding:10px 20px; border-radius:8px; font-weight:bold; cursor:pointer;">Add Task</button>
            </div>
        </form>
    </div>

    <?php foreach ($sections as $title => $tasks): ?>
        <div class="section-header <?php echo ($title == $current_phase) ? 'active-phase' : ''; ?>"><?php echo $title; ?> Tasks</div>
        <table>
            <colgroup>
                <col style="width: 45%;">
                <col style="width: 25%;">
                <col style="width: 30%;">
            </colgroup>
            <tbody>
                <?php if (empty($tasks)): ?>
                    <tr><td colspan="3" class="align-center-left" style="color:var(--coffee-light);">No tasks listed.</td></tr>
                <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                    <tr>
                        <td class="<?php echo ($task['status'] == 'Done') ? 'done' : ''; ?>">
                            <b><?php echo htmlspecialchars($task['task_name']); ?></b>
                            <?php if($task['is_permanent']): ?><br><span style="color:var(--coffee-light); font-size:10px;">📌 ROUTINE</span><?php endif; ?>
                            <?php if($task['deadline']): ?><br><small>📅 <?php echo date('M j, h:i A', strtotime($task['deadline'])); ?></small><?php endif; ?>
                        </td>
                        
                        <td class="text-center align-center-left">
                            <span class="status-badge <?php echo ($task['status'] == 'Done') ? 'status-done' : 'status-pending'; ?>">
                                <?php echo $task['status']; ?>
                            </span>
                        </td>

                        <td class="text-center">
                            <div style="display: flex; align-items: center; justify-content: center; gap: 10px;">
                                <a href="?toggle_id=<?php echo $task['id']; ?>" class="btn-update-pill">Update</a>
                                <a href="?delete_id=<?php echo $task['id']; ?>" style="color:#A52A2A; text-decoration:none; font-weight:bold;" onclick="return confirm('Remove task?')">X</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    function confirmLogout(e) {
        e.preventDefault();
        Swal.fire({
            title: 'Logout?', icon: 'question', showCancelButton: true, confirmButtonColor: '#6F4E37', confirmButtonText: 'Yes'
        }).then((result) => { if (result.isConfirmed) window.location.href = 'logout.php'; });
    }
    
    flatpickr("#date-picker", { enableTime: true, dateFormat: "Y-m-d H:i:S" });
    
    function updateClock() {
        const now = new Date();
        document.getElementById('live-clock').innerText = now.toLocaleString();
        const hour = now.getHours();
        if (hour >= 18 || hour < 6) document.body.classList.add('night-mode');
        else document.body.classList.remove('night-mode');
    }
    setInterval(updateClock, 1000); updateClock();

    const playlist = <?php echo json_encode($playlist); ?>;
    let currentIdx = 0;
    const audio = document.getElementById('bgMusic');
    const playBtn = document.getElementById('playBtn');
    const seeker = document.getElementById('musicSeeker');
    const curTimeTxt = document.getElementById('currentTime');
    const durTimeTxt = document.getElementById('durationTime');

    function formatTime(seconds) {
        if (isNaN(seconds)) return "0:00";
        const mins = Math.floor(seconds / 60);
        const secs = Math.floor(seconds % 60);
        return mins + ":" + (secs < 10 ? "0" : "") + secs;
    }

    function toggleMusic() { 
        if(audio.paused) { audio.play(); playBtn.innerText="⏸"; } 
        else { audio.pause(); playBtn.innerText="▶"; }
    }
    function playSongAtIndex(idx) { currentIdx = idx; loadAndPlay(); }
    function nextSong() { currentIdx = (currentIdx + 1) % playlist.length; loadAndPlay(); }
    function prevSong() { currentIdx = (currentIdx - 1 + playlist.length) % playlist.length; loadAndPlay(); }
    function loadAndPlay() {
        if(!playlist.length) return;
        audio.src = playlist[currentIdx].src;
        document.getElementById('songTitle').innerText = 'Now Playing: ' + playlist[currentIdx].title;
        curTimeTxt.innerText = "0:00";
        durTimeTxt.innerText = "0:00";
        audio.play();
        playBtn.innerText="⏸";
    }

    audio.addEventListener('loadedmetadata', () => { durTimeTxt.innerText = formatTime(audio.duration); });
    audio.addEventListener('timeupdate', () => { 
        seeker.value = (audio.currentTime / audio.duration) * 100 || 0; 
        curTimeTxt.innerText = formatTime(audio.currentTime);
    });
    function seekAudio() { audio.currentTime = (seeker.value / 100) * audio.duration; }
    audio.addEventListener('ended', nextSong);
</script>
</body>
</html>