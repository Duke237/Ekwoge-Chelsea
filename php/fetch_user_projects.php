<?php
session_start();
require_once 'db.php';

// For testing purposes, if user is not logged in, return all projects
if (!isset($_SESSION['user_id'])) {
    try {
        $conn = getConnection();
        
        // Fetch all projects for testing
        $stmt = $conn->prepare("SELECT id, project_name as project_name, description, created_at FROM projects ORDER BY created_at DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $projects = [];
        while ($row = $result->fetch_assoc()) {
            $projects[] = [
                'id' => $row['id'],
                'project_name' => $row['project_name'],
                'description' => $row['description'],
                'created_at' => $row['created_at']
            ];
        }
        
        $conn->close();
        
        sendJsonResponse(true, 'Projects fetched successfully', ['projects' => $projects]);
        
    } catch (Exception $e) {
        sendJsonResponse(false, 'Database error: ' . $e->getMessage());
    }
    exit;
}

try {
    $conn = getConnection();
    
    $user_id = $_SESSION['user_id'];
    
    // Fetch user's projects
    $stmt = $conn->prepare("SELECT id, project_name as project_name, description, created_at FROM projects WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $projects = [];
    while ($row = $result->fetch_assoc()) {
        $projects[] = [
            'id' => $row['id'],
            'project_name' => $row['project_name'],
            'description' => $row['description'],
            'created_at' => $row['created_at']
        ];
    }
    
    $conn->close();
    
    sendJsonResponse(true, 'Projects fetched successfully', ['projects' => $projects]);
    
} catch (Exception $e) {
    sendJsonResponse(false, 'Database error: ' . $e->getMessage());
}
?>
