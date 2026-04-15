<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'config.php';

// Get and sanitize filter date
$selected_date = $_GET['filter_date'] ?? '';

// Build Query
$query = "SELECT task_name, section, deadline, status FROM tasks WHERE user_id = :uid";
if (!empty($selected_date)) {
    $query .= " AND DATE(deadline) = :selected_date";
}
$query .= " ORDER BY deadline DESC";

$stmt = $pdo->prepare($query);
$params = ['uid' => $_SESSION['user_id']];
if (!empty($selected_date)) { $params['selected_date'] = $selected_date; }
$stmt->execute($params);
$history_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Task History Log</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        :root { 
            --coffee-dark: #4B3621; 
            --coffee-medium: #6F4E37; 
            --coffee-light: #C19A6B; 
            --cream: #EADDCA; 
        }

        body, .history-container, td, th, .filter-section { transition: 0.8s ease; }
        
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f8f4b5; display: flex; justify-content: center; padding: 40px; margin: 0; min-height: 100vh; }
        
        .history-container { 
            width: 100%; 
            max-width: 900px; 
            background: #fff; 
            padding: 30px; 
            border-radius: 15px; 
            box-shadow: 0 10px 30px rgba(111, 78, 55, 0.15); 
            border: 1px solid var(--cream);
        }
        
        .header-row { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            background: var(--coffee-dark); 
            padding: 20px; 
            border-radius: 12px; 
            margin-bottom: 25px; 
        }
        .header-row h2 { color: #fff; margin: 0; font-size: 22px; }

        .filter-section { 
            margin-bottom: 25px; 
            background: #FAF7F2; 
            padding: 15px; 
            border-radius: 12px; 
            display: flex; 
            gap: 15px; 
            align-items: center; 
            border: 1px solid var(--cream);
        }
        
        table { width: 100%; border-collapse: collapse; }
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
        td { padding: 15px 12px; border-bottom: 1px solid #F0E6D2; color: var(--coffee-dark); font-size: 14px; }

        .status-pill { 
            padding: 6px 12px; 
            border-radius: 20px; 
            font-size: 10px; 
            font-weight: bold; 
            text-transform: uppercase; 
        }
        .status-done { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .status-pending { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }

        .btn-back { 
            background: var(--coffee-medium); 
            color: white; 
            text-decoration: none; 
            padding: 10px 18px; 
            border-radius: 8px; 
            font-size: 13px; 
            font-weight: bold; 
            transition: 0.3s; 
        }
        .btn-back:hover { background: var(--coffee-light); transform: scale(1.05); }
        
        button.btn-filter { 
            background: var(--coffee-dark); 
            color: white; 
            border: none; 
            padding: 8px 18px; 
            border-radius: 8px; 
            cursor: pointer; 
            font-weight: bold; 
        }

        input#filter_date {
            padding: 8px; 
            border-radius: 8px; 
            border: 2px solid var(--cream); 
            outline: none;
        }
        input#filter_date:focus { border-color: var(--coffee-light); }

        /* --- Night Mode: Dashbord Matching --- */
        body.night-mode { background-color: #121212 !important; }
        body.night-mode .history-container { background: #1E1E1E; color: #E5E5E7; border-color: #333; }
        body.night-mode .header-row { background: #2C1E14; border: 1px solid var(--coffee-medium); }
        body.night-mode td { border-bottom-color: #2C2C2E; color: #E5E5E7; }
        body.night-mode .filter-section { background: #262626; border-color: #3A3A3C; }
        body.night-mode th { background: #2C2C2E; color: var(--cream); }
        body.night-mode input#filter_date { background: #121212; color: #fff; border-color: #444; }
    </style>
</head>
<body>

<div class="history-container">
    <div class="header-row">
        <h2>📜 Task History Log</h2>
        <a href="index.php" class="btn-back">← Dashboard</a>
    </div>

    <div class="filter-section">
        <form method="GET" style="display:flex; gap:12px; align-items:center; width: 100%;">
            <label for="filter_date" style="color:var(--coffee-medium);"><b>Filter Date:</b></label>
            <input type="text" id="filter_date" name="filter_date" value="<?php echo htmlspecialchars($selected_date); ?>" placeholder="Select Date">
            <button type="submit" class="btn-filter">Apply Filter</button>
            <?php if(!empty($selected_date)): ?>
                <a href="History.php" style="font-size:12px; color:#A52A2A; text-decoration:none; font-weight:bold; margin-left:10px;">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>Task Description</th>
                <th>Category</th>
                <th>Deadline</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($history_tasks)): ?>
                <tr><td colspan="4" style="text-align:center; padding:50px; color:var(--coffee-light);">No tasks found. Time to be productive! 💪</td></tr>
            <?php else: ?>
                <?php foreach ($history_tasks as $task): ?>
                <tr>
                    <td style="font-weight: 600;"><?php echo htmlspecialchars($task['task_name']); ?></td>
                    <td><span style="color:var(--coffee-light); font-size:12px; font-weight:bold;">#<?php echo htmlspecialchars($task['section']); ?></span></td>
                    <td style="font-family: monospace; color: var(--coffee-medium);">
                        <?php echo $task['deadline'] ? date('M d, Y | h:i A', strtotime($task['deadline'])) : '---'; ?>
                    </td>
                    <td>
                        <span class="status-pill <?php echo ($task['status'] == 'Done') ? 'status-done' : 'status-pending'; ?>">
                            <?php echo $task['status']; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    flatpickr("#filter_date", {
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "F j, Y",
    });

    function checkNightMode() {
        const hour = new Date().getHours();
        if (hour >= 18 || hour < 6) {
            document.body.classList.add('night-mode');
        } else {
            document.body.classList.remove('night-mode');
        }
    }
    checkNightMode();
    setInterval(checkNightMode, 60000);
</script>
</body>
</html>