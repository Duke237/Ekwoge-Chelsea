<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'User not authenticated');
}

try {
    $conn = getConnection();
    $user_id = (int)$_SESSION['user_id'];
    
    // Get total tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM tasks WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $totalTasks = $stmt->get_result()->fetch_assoc()['total'];
    
    // Get completed tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as completed FROM tasks WHERE user_id = ? AND status = 'Completed'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $completedTasks = $stmt->get_result()->fetch_assoc()['completed'];
    
    // Get pending tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as pending FROM tasks WHERE user_id = ? AND status = 'Pending'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $pendingTasks = $stmt->get_result()->fetch_assoc()['pending'];

    // Get in-progress tasks
    $stmt = $conn->prepare("SELECT COUNT(*) as in_progress FROM tasks WHERE user_id = ? AND status = 'In Progress'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $inProgressTasks = $stmt->get_result()->fetch_assoc()['in_progress'];
    
    // Get tasks due today
    $stmt = $conn->prepare("SELECT COUNT(*) as today FROM tasks WHERE user_id = ? AND DATE(due_date) = CURDATE()");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $todayTasks = $stmt->get_result()->fetch_assoc()['today'];
    
    $conn->close();
    
    sendJsonResponse(true, 'Stats fetched successfully', [
        'totalTasks' => $totalTasks,
        'completedTasks' => $completedTasks,
        'pendingTasks' => $pendingTasks,
        'inProgressTasks' => $inProgressTasks,
        'todayTasks' => $todayTasks
    ]);
    
} catch (Exception $e) {
    sendJsonResponse(false, 'Database error: ' . $e->getMessage());
}
?>
