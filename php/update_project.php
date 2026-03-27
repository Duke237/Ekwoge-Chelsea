<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Unauthorized');
}

header('Content-Type: application/json');

// Only allow POST/PUT/DELETE requests
if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'DELETE'])) {
    sendJsonResponse(false, 'Method not allowed');
}

try {
    $data = getRequestData();
    
    $user_id = (int)$_SESSION['user_id'];
    $action = isset($data['action']) ? $data['action'] : 'update';
    
    // Get database connection
    $conn = getConnection();
    
    switch ($action) {
        case 'update':
            // Update project
            if (!isset($data['project_id']) || empty($data['project_id'])) {
                sendJsonResponse(false, 'Project ID is required');
            }
            
            $project_id = (int)$data['project_id'];
            
            // Check if project exists and belongs to user
            $checkQuery = "SELECT id FROM projects WHERE id = ? AND user_id = ?";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->bind_param('ii', $project_id, $user_id);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows === 0) {
                sendJsonResponse(false, 'Project not found');
            }
            
            $updateFields = [];
            $params = [];
            $types = '';
            
            // Check which fields to update
            $updatableFields = ['project_name', 'description'];
            
            foreach ($updatableFields as $field) {
                if (isset($data[$field])) {
                    $updateFields[] = "$field = ?";
                    $params[] = trim((string)$data[$field]);
                    $types .= 's';
                }
            }
            
            if (empty($updateFields)) {
                sendJsonResponse(false, 'No fields to update');
            }
            
            // Build update query
            $updateQuery = "UPDATE projects SET " . implode(', ', $updateFields) . " WHERE id = ? AND user_id = ?";
            $params[] = $project_id;
            $params[] = $user_id;
            $types .= 'ii';
            
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                // Get updated project
                $fetchQuery = "SELECT * FROM projects WHERE id = ? AND user_id = ?";
                $fetchStmt = $conn->prepare($fetchQuery);
                $fetchStmt->bind_param('ii', $project_id, $user_id);
                $fetchStmt->execute();
                $result = $fetchStmt->get_result();
                $projectData = $result->fetch_assoc();
                
                $project = [
                    'id' => (int)$projectData['id'],
                    'project_name' => $projectData['project_name'],
                    'description' => $projectData['description'],
                    'created_at' => $projectData['created_at']
                ];
                
                sendJsonResponse(true, 'Project updated successfully', ['project' => $project]);
            } else {
                throw new Exception('Failed to update project');
            }
            break;
            
        case 'delete':
            // Delete project
            if (!isset($data['project_id']) || empty($data['project_id'])) {
                sendJsonResponse(false, 'Project ID is required');
            }
            
            $project_id = (int)$data['project_id'];
            
            // Check if project exists and belongs to user
            $checkQuery = "SELECT id FROM projects WHERE id = ? AND user_id = ?";
            $checkStmt = $conn->prepare($checkQuery);
            $checkStmt->bind_param('ii', $project_id, $user_id);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows === 0) {
                sendJsonResponse(false, 'Project not found');
            }

            // Delete tasks under this project first (matches UI expectation).
            $deleteTasksQuery = "DELETE FROM tasks WHERE project_id = ? AND user_id = ?";
            $deleteTasksStmt = $conn->prepare($deleteTasksQuery);
            $deleteTasksStmt->bind_param('ii', $project_id, $user_id);
            $deleteTasksStmt->execute();
            
            $deleteQuery = "DELETE FROM projects WHERE id = ? AND user_id = ?";
            $stmt = $conn->prepare($deleteQuery);
            $stmt->bind_param('ii', $project_id, $user_id);
            
            if ($stmt->execute()) {
                sendJsonResponse(true, 'Project deleted successfully');
            } else {
                throw new Exception('Failed to delete project');
            }
            break;
            
        default:
            sendJsonResponse(false, 'Invalid action');
            break;
    }
    
} catch (Exception $e) {
    error_log("Error updating project: " . $e->getMessage());
    sendJsonResponse(false, 'Failed to update project: ' . $e->getMessage());
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>
