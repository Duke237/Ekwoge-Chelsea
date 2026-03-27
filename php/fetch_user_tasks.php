<?php
session_start();
require_once 'db.php';

// For testing purposes, if user is not logged in, return all tasks
if (!isset($_SESSION['user_id'])) {
    try {
        $conn = getConnection();
        
        // Fetch all tasks for testing
        $stmt = $conn->prepare("SELECT t.id, t.title, t.description, t.due_date, t.priority, t.status, t.created_at, t.project_id, p.project_name FROM tasks t LEFT JOIN projects p ON t.project_id = p.id ORDER BY t.created_at DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $tasks = [];
        while ($row = $result->fetch_assoc()) {
            $tasks[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'description' => $row['description'],
                'due_date' => $row['due_date'],
                'priority' => $row['priority'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'project_id' => $row['project_id'] ? (int)$row['project_id'] : null,
                'project_name' => $row['project_name']
            ];
        }
        
        $conn->close();
        
        sendJsonResponse(true, 'Tasks fetched successfully', ['tasks' => $tasks]);
        
    } catch (Exception $e) {
        sendJsonResponse(false, 'Database error: ' . $e->getMessage());
    }
    exit;
}

try {
    $conn = getConnection();
    
    $user_id = $_SESSION['user_id'];
    
    // Fetch user's tasks
    $stmt = $conn->prepare("SELECT t.id, t.title, t.description, t.due_date, t.priority, t.status, t.created_at, t.project_id, p.project_name FROM tasks t LEFT JOIN projects p ON t.project_id = p.id WHERE t.user_id = ? ORDER BY t.created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tasks = [];
    while ($row = $result->fetch_assoc()) {
        $tasks[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'due_date' => $row['due_date'],
            'priority' => $row['priority'],
            'status' => $row['status'],
            'created_at' => $row['created_at'],
            'project_id' => $row['project_id'] ? (int)$row['project_id'] : null,
            'project_name' => $row['project_name']
        ];
    }
    
    $conn->close();
    
    sendJsonResponse(true, 'Tasks fetched successfully', ['tasks' => $tasks]);
    
} catch (Exception $e) {
    sendJsonResponse(false, 'Database error: ' . $e->getMessage());
}
?>
