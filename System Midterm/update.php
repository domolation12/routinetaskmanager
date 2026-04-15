<?php
include 'config.php';

if (isset($_GET['id']) && isset($_GET['current'])) {
    $id = $_GET['id'];
    // Determine kunganong status ang bagong ilalagay base sa current status
    $newStatus = ($_GET['current'] == 'Pending') ? 'Done' : 'Pending';

    // Update the database
    $sql = "UPDATE tasks SET status = :status WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['status' => $newStatus, 'id' => $id]);
}

header("Location: index.php");
exit;