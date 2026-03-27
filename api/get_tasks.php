<?php
// Simple API endpoint for getting tasks without authentication for testing
include '../php/db.php';

header("Content-Type: application/json");

try {
    $conn = getConnection();
    
    $sql = "SELECT tasks.*, projects.project_name AS project_name
            FROM tasks
            LEFT JOIN projects ON tasks.project_id = projects.id
            ORDER BY tasks.id DESC";
    $result = mysqli_query($conn, $sql);
    
    $tasks = [];
    
    while($row = mysqli_fetch_assoc($result)){
        $tasks[] = $row;
    }
    
    echo json_encode($tasks);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
