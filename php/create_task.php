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
    $requiredFields = ['title'];
    $validationErrors = validateInput($data, $requiredFields);
    
    if (!empty($validationErrors)) {
        sendJsonResponse(false, 'Validation failed', ['errors' => $validationErrors]);
    }
    
    // Get database connection
    $conn = getConnection();
    
    // Sanitize and prepare data
    $user_id = $_SESSION['user_id'];
    $title = trim($data['title']);
    $description = isset($data['description']) ? trim($data['description']) : null;
    $due_date = isset($data['due_date']) && !empty($data['due_date']) ? $data['due_date'] : null;
    $priority = isset($data['priority']) ? $data['priority'] : 'Medium';
    $status = isset($data['status']) ? $data['status'] : 'Pending';
    $project_id = isset($data['project_id']) && !empty($data['project_id']) ? (int)$data['project_id'] : null;
    
    // Validate priority
    $validPriorities = ['Low', 'Medium', 'High'];
    if (!in_array($priority, $validPriorities)) {
        $priority = 'Medium';
    }
    
    // Validate status
    $validStatuses = ['Pending', 'Completed'];
    if (!in_array($status, $validStatuses)) {
        $status = 'Pending';
    }
    
    // Validate project_id if provided (must belong to current user)
    if ($project_id) {
        $projectCheck = $conn->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ?");
        $projectCheck->bind_param('ii', $project_id, $user_id);
        $projectCheck->execute();
        $projectResult = $projectCheck->get_result();
        
        if ($projectResult->num_rows === 0) {
            sendJsonResponse(false, 'Invalid project ID');
        }
    }
    
    // Validate due date if provided
    if ($due_date) {
        $dueDateObj = DateTime::createFromFormat('Y-m-d', $due_date);
        if (!$dueDateObj || $dueDateObj->format('Y-m-d') !== $due_date) {
            sendJsonResponse(false, 'Invalid due date format. Use YYYY-MM-DD');
        }
    }
    
    // Insert task
    $insertQuery = "
        INSERT INTO tasks (user_id, title, description, due_date, priority, status, project_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ";
    
    $stmt = $conn->prepare($insertQuery);
    $stmt->bind_param('isssssi', $user_id, $title, $description, $due_date, $priority, $status, $project_id);
    
    if ($stmt->execute()) {
        $taskId = $conn->insert_id;
        
        // Fetch the created task with project details
        $fetchQuery = "
            SELECT 
                t.*,
                p.project_name
            FROM tasks t
            LEFT JOIN projects p ON t.project_id = p.id
            WHERE t.id = ?
        ";
        
        $fetchStmt = $conn->prepare($fetchQuery);
        $fetchStmt->bind_param('i', $taskId);
        $fetchStmt->execute();
        $result = $fetchStmt->get_result();
        $taskData = $result->fetch_assoc();
        
        $task = [
            'id' => (int)$taskData['id'],
            'title' => $taskData['title'],
            'description' => $taskData['description'],
            'due_date' => $taskData['due_date'],
            'priority' => $taskData['priority'],
            'status' => $taskData['status'],
            'project_id' => $taskData['project_id'] ? (int)$taskData['project_id'] : null,
            'project_name' => $taskData['project_name'],
            'created_at' => $taskData['created_at']
        ];
        
        sendJsonResponse(true, 'Task created successfully', ['task' => $task]);
    } else {
        throw new Exception('Failed to create task');
    }
    
} catch (Exception $e) {
    error_log("Error creating task: " . $e->getMessage());
    sendJsonResponse(false, 'Failed to create task: ' . $e->getMessage());
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
