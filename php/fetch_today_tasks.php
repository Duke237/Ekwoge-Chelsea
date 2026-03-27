<?php
session_start();
require_once 'db.php';

// For testing purposes, if user is not logged in, return all tasks for today
if (!isset($_SESSION['user_id'])) {
    try {
        $conn = getConnection();
        
        // Get today's date
        $today = date('Y-m-d');
        
        // Fetch all tasks due today for testing
        $stmt = $conn->prepare("
            SELECT
                t.id,
                t.title,
                t.description,
                t.due_date,
                t.priority,
                t.status,
                t.project_id,
                t.created_at,
                p.project_name as project_name
            FROM tasks t
            LEFT JOIN projects p ON p.id = t.project_id
            WHERE DATE(t.created_at) = ?
            ORDER BY
                CASE LOWER(t.priority)
                    WHEN 'high' THEN 1
                    WHEN 'medium' THEN 2
                    ELSE 3
                END,
                t.id DESC
        ");
        $stmt->bind_param("s", $today);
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
                'project_id' => $row['project_id'] !== null ? (int)$row['project_id'] : null,
                'project_name' => $row['project_name'],
                'created_at' => $row['created_at']
            ];
        }
        
        $conn->close();
        
        sendJsonResponse(true, 'Today\'s tasks fetched successfully', ['tasks' => $tasks]);
        
    } catch (Exception $e) {
        sendJsonResponse(false, 'Database error: ' . $e->getMessage());
    }
    exit;
}

try {
    $conn = getConnection();
    $user_id = (int)$_SESSION['user_id'];
    
    // Get today's date
    $today = date('Y-m-d');
    
    // Fetch tasks due today
    $stmt = $conn->prepare("
        SELECT
            t.id,
            t.title,
            t.description,
            t.due_date,
            t.priority,
            t.status,
            t.project_id,
            t.created_at,
            p.project_name
        FROM tasks t
        LEFT JOIN projects p ON p.id = t.project_id
        WHERE t.user_id = ? AND DATE(t.created_at) = ?
        ORDER BY
            CASE t.priority
                WHEN 'High' THEN 1
                WHEN 'Medium' THEN 2
                ELSE 3
            END,
            t.id DESC
    ");
    $stmt->bind_param("is", $user_id, $today);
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
            'project_id' => $row['project_id'] !== null ? (int)$row['project_id'] : null,
            'project_name' => $row['project_name'],
            'created_at' => $row['created_at']
        ];
    }
    
    $conn->close();
    
    sendJsonResponse(true, 'Today\'s tasks fetched successfully', ['tasks' => $tasks]);
    
} catch (Exception $e) {
    sendJsonResponse(false, 'Database error: ' . $e->getMessage());
}
?>
