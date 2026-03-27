<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Unauthorized');
}

header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Method not allowed');
}

try {
    // Get JSON input
    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true);
    
    // If no JSON input, try to get from POST data
    if (!$data) {
        $data = $_POST;
    }
    
    // Validate required fields
    $requiredFields = ['project_name'];
    $validationErrors = validateInput($data, $requiredFields);
    
    if (!empty($validationErrors)) {
        sendJsonResponse(false, 'Validation failed', ['errors' => $validationErrors]);
    }
    
    // Get database connection
    $conn = getConnection();
    
    // Sanitize and prepare data
    $user_id = $_SESSION['user_id'];
    $project_name = trim($data['project_name']);
    $description = isset($data['description']) ? trim($data['description']) : null;
    
    // Check if project name already exists for this user
    $checkQuery = "SELECT id FROM projects WHERE project_name = ? AND user_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param('si', $project_name, $user_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        sendJsonResponse(false, 'A project with this name already exists');
    }
    
    // Insert project
    $insertQuery = "
        INSERT INTO projects (user_id, project_name, description)
        VALUES (?, ?, ?)
    ";
    
    $stmt = $conn->prepare($insertQuery);
    $stmt->bind_param('iss', $user_id, $project_name, $description);
    
    if ($stmt->execute()) {
        $projectId = $conn->insert_id;
        
        // Fetch the created project
        $fetchQuery = "
            SELECT 
                p.*,
                COUNT(t.id) as task_count,
                SUM(CASE WHEN t.status = 'Completed' THEN 1 ELSE 0 END) as completed_tasks
            FROM projects p
            LEFT JOIN tasks t ON p.id = t.project_id
            WHERE p.id = ? AND p.user_id = ?
            GROUP BY p.id
        ";
        
        $fetchStmt = $conn->prepare($fetchQuery);
        $fetchStmt->bind_param('ii', $projectId, $user_id);
        $fetchStmt->execute();
        $result = $fetchStmt->get_result();
        $projectData = $result->fetch_assoc();
        
        $project = [
            'id' => (int)$projectData['id'],
            'project_name' => $projectData['project_name'],
            'description' => $projectData['description'],
            'created_at' => $projectData['created_at'],
            'task_count' => (int)$projectData['task_count'],
            'completed_tasks' => (int)$projectData['completed_tasks'],
            'completion_percentage' => $projectData['task_count'] > 0 
                ? round(($projectData['completed_tasks'] / $projectData['task_count']) * 100, 1) 
                : 0
        ];
        
        sendJsonResponse(true, 'Project created successfully', ['project' => $project]);
    } else {
        throw new Exception('Failed to create project');
    }
    
} catch (Exception $e) {
    error_log("Error creating project: " . $e->getMessage());
    sendJsonResponse(false, 'Failed to create project: ' . $e->getMessage());
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
