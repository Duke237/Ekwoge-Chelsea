<?php
// Simple API endpoint for getting projects without authentication for testing
include '../php/db.php';

header("Content-Type: application/json");

try {
    $conn = getConnection();
    
    $sql = "SELECT * FROM projects ORDER BY id DESC";
    $result = mysqli_query($conn, $sql);
    
    $projects = [];
    
    while($row = mysqli_fetch_assoc($result)){
        $projects[] = $row;
    }
    
    echo json_encode($projects);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
