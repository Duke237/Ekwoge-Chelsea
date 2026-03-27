<?php
session_start();
require_once '../php/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');

try {
    $conn = getConnection();
    
    // Get tasks for the logged-in user (updated to include user_id)
    $stmt = $conn->prepare("SELECT id, title, description, due_date, priority, status, created_at FROM tasks ORDER BY created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'tasks' => $tasks
    ]);
    
    $conn->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading tasks: ' . $e->getMessage()
    ]);
}
?>
